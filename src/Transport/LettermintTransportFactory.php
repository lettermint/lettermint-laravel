<?php

namespace Lettermint\Laravel\Transport;

use Lettermint\Exceptions\ConflictException;
use Lettermint\Exceptions\LettermintException;
use Lettermint\Lettermint;
use LogicException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Header\MetadataHeader;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

class LettermintTransportFactory extends AbstractTransport
{
    protected const BYPASS_HEADERS = [
        'from',
        'to',
        'cc',
        'bcc',
        'subject',
        'content-type',
        'sender',
        'reply-to',
        'idempotency-key',
        'x-lm-tag',
    ];

    /**
     * Create a new Lettermint transport instance.
     */
    public function __construct(
        protected Lettermint $lettermint,
        protected array $config = [],
        protected ?JobContext $jobs = null,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritDoc}
     *
     * The transport (and the Lettermint client it holds) lives for the lifetime
     * of the mailer, e.g. a whole queue worker. Each message is therefore built
     * as a local payload and sent in a single emails->send() call together with
     * its idempotency key, so no per-message state can survive a failed send
     * and leak into the next one.
     *
     * @throws TransportException When the SDK rejects the message or the API
     *                            fails; the code is the HTTP status, or 0 when
     *                            no response was received.
     */
    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();

        if (! $original instanceof Message) {
            throw new LogicException('Lettermint transport requires a Message instance, RawMessage given.');
        }

        $email = MessageConverter::toEmail($original);
        $envelope = $message->getEnvelope();

        if ($email->getSubject() === null) {
            throw new TransportException('Lettermint requires a subject, but the email has none.');
        }

        $attachments = $this->getAttachments($email);
        $idempotencyKey = $this->resolveIdempotencyKey($email, $envelope);

        try {
            $result = $this->lettermint->emails->send(
                $this->buildPayload($email, $envelope, $attachments),
                idempotencyKey: $idempotencyKey,
            );
            // get() rather than ->message_id: a response without the field
            // must not set an empty Message-ID.
            $messageId = $result->get('message_id');

            if (is_string($messageId) && $messageId !== '') {
                // RFC 5322 requires Message-ID format: <local-part@domain>
                // Format the message_id to comply with RFC 5322 if it doesn't contain @
                $formattedId = str_contains($messageId, '@')
                    ? $messageId
                    : $messageId.'@lmta.net';

                $message->setMessageId($formattedId);
            }
        } catch (ConflictException $exception) {
            if ($idempotencyKey === null || $email->getHeaders()->has('Idempotency-Key')) {
                throw $this->transportException($exception);
            }

            // Only an attempt of the same job can use an automatic key, so the
            // email may already have been sent. A new key could send it twice.
            throw new TransportException(
                sprintf(
                    'Sending email via Lettermint API failed: %s An earlier attempt of this queued job already used its automatic idempotency key, so the email may already have been sent. Check the message in Lettermint before you send it again.',
                    $exception->getMessage(),
                ),
                $exception->getCode(),
                $exception
            );
        } catch (LettermintException $exception) {
            throw $this->transportException($exception);
        }
    }

    /**
     * ApiException and UnexpectedResponseException carry the HTTP status as
     * their code; exceptions raised before a response carry 0.
     */
    protected function transportException(LettermintException $exception): TransportException
    {
        return new TransportException(
            sprintf('Sending email via Lettermint API failed: %s', $exception->getMessage()),
            $exception->getCode(),
            $exception
        );
    }

    /**
     * Build the request body for the Lettermint send endpoint.
     *
     * @param  list<array{filename: string, content: string, content_type: string, content_id?: string}>  $attachments
     * @return array<string, mixed>
     */
    protected function buildPayload(Email $email, Envelope $envelope, array $attachments): array
    {
        $payload = [
            'headers' => $this->getCustomHeaders($email),
            'from' => $envelope->getSender()->toString(),
            'to' => array_values($this->stringifyAddresses($this->getRecipients($email, $envelope))),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'cc' => array_values($this->stringifyAddresses($email->getCc())),
            'bcc' => array_values($this->stringifyAddresses($email->getBcc())),
            'reply_to' => array_values($this->stringifyAddresses($email->getReplyTo())),
        ];

        if (isset($this->config['route_id']) && $this->config['route_id']) {
            $payload['route'] = (string) $this->config['route_id'];
        }

        $tag = $this->resolveTag($email);
        if ($tag !== null) {
            $payload['tag'] = $tag;
        }

        $tags = $this->resolveNamedTags($email);
        if ($tags !== []) {
            $payload['tags'] = $tags;
        }

        $metadata = $this->resolveMetadata($email);
        if (! empty($metadata)) {
            $payload['metadata'] = $metadata;
        }

        if ($attachments !== []) {
            $payload['attachments'] = $attachments;
        }

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    protected function getCustomHeaders(Email $email): array
    {
        $headers = [];

        foreach ($email->getHeaders()->all() as $name => $header) {
            if (in_array($name, self::BYPASS_HEADERS, true)) {
                continue;
            }

            $headers[$header->getName()] = $header->getBodyAsString();
        }

        return $headers;
    }

    /**
     * @return list<array{filename: string, content: string, content_type: string, content_id?: string}>
     *
     * @throws TransportException When an attachment has no filename, which the Lettermint API requires.
     */
    protected function getAttachments(Email $email): array
    {
        $attachments = [];

        foreach ($email->getAttachments() as $attachment) {
            $attachmentHeaders = $attachment->getPreparedHeaders();
            $filename = $attachmentHeaders->getHeaderParameter('Content-Disposition', 'filename');
            $contentType = $attachmentHeaders->get('Content-Type')->getBody();

            if ($filename === null || $filename === '') {
                throw new TransportException(sprintf(
                    'Lettermint requires every attachment to have a filename, but a "%s" attachment has none. Pass a name when attaching the file.',
                    $contentType,
                ));
            }

            $item = [
                'filename' => $filename,
                'content' => str_replace("\r\n", '', $attachment->bodyToString()),
                'content_type' => $contentType,
            ];

            $contentId = $attachmentHeaders->get('Content-ID');
            if ($contentId) {
                $item['content_id'] = trim($contentId->getBodyAsString(), '<>');
            }

            $attachments[] = $item;
        }

        return $attachments;
    }

    /**
     * The Idempotency-Key header of the email, or, with automatic idempotency,
     * a key for the email in the running queue job.
     *
     * The automatic key identifies the send, not the content: a retry of the
     * job sends the email with the same key, and the same email sent again by
     * another job gets a new key. A key derived from the content would make
     * Lettermint drop a second email with the same content, and reject a
     * second email with the same key but different content (HTTP 409).
     *
     * Outside a queue job there is no automatic retry, so there is no
     * automatic key.
     */
    protected function resolveIdempotencyKey(Email $email, Envelope $envelope): ?string
    {
        // A custom idempotency key in the headers always overrides the config.
        $customIdempotencyKey = $email->getHeaders()->get('Idempotency-Key');
        if ($customIdempotencyKey) {
            return $customIdempotencyKey->getBodyAsString();
        }

        // Automatic idempotency is off unless the mailer sets it to true.
        if (($this->config['idempotency'] ?? false) !== true) {
            return null;
        }

        $recipients = array_unique(array_map(
            fn (Address $address): string => strtolower($address->getAddress()),
            $envelope->getRecipients(),
        ));
        sort($recipients);

        return $this->jobs?->nextKey(serialize([
            strtolower($envelope->getSender()->getAddress()),
            $recipients,
        ]));
    }

    /**
     * The single legacy tag: the last tag without a colon, or the X-LM-Tag
     * header when there is none.
     */
    protected function resolveTag(Email $email): ?string
    {
        $tag = null;

        foreach ($email->getHeaders()->all() as $header) {
            if ($header instanceof TagHeader && ! $this->isNamedTag($header->getValue())) {
                $tag = $header->getValue();
            }
        }

        if ($tag !== null) {
            return $tag;
        }

        // Fallback: Check for X-LM-Tag header for backward compatibility
        return $email->getHeaders()->get('X-LM-Tag')?->getBodyAsString();
    }

    /**
     * The name/value tags, from tags written as `name:value`. When a name is
     * used more than once, the last value wins. The Lettermint SDK checks the
     * names, values and count before the request is sent.
     *
     * @return list<array{name: string, value: string}>
     */
    protected function resolveNamedTags(Email $email): array
    {
        $tags = [];

        foreach ($email->getHeaders()->all() as $header) {
            if ($header instanceof TagHeader && $this->isNamedTag($header->getValue())) {
                [$name, $value] = explode(':', $header->getValue(), 2);
                $tags[$name] = $value;
            }
        }

        return array_map(
            fn (string $name, string $value): array => ['name' => $name, 'value' => $value],
            array_map('strval', array_keys($tags)),
            array_values($tags),
        );
    }

    /**
     * A colon is not valid in a legacy tag, so a tag that contains one is a
     * name/value tag.
     */
    protected function isNamedTag(string $tag): bool
    {
        return str_contains($tag, ':');
    }

    /**
     * @return array<string, string>
     */
    protected function resolveMetadata(Email $email): array
    {
        $metadata = [];

        foreach ($email->getHeaders()->all() as $header) {
            if ($header instanceof MetadataHeader) {
                $metadata[$header->getKey()] = $header->getValue();
            }
        }

        return $metadata;
    }

    protected function getRecipients(Email $email, Envelope $envelope): array
    {
        $copies = array_merge($email->getCc(), $email->getBcc());

        return array_filter($envelope->getRecipients(), function (Address $address) use ($copies) {
            return in_array($address, $copies, true) === false;
        });
    }

    public function __toString(): string
    {
        return 'lettermint';
    }
}
