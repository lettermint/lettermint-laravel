<?php

namespace Lettermint\Laravel\Tests\Support\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Sends emails through the lettermint mailer, and can fail after it has sent
 * them, like a job whose send was accepted but whose next step failed.
 */
class SendEmails implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * @param  list<array{to: string, subject: string}>  $emails
     */
    public function __construct(
        public array $emails,
        public bool $failFirstAttempt = false,
        public bool $reverseOnRetry = false,
        public bool $renderAttempt = false,
    ) {}

    public function handle(): void
    {
        $emails = $this->reverseOnRetry && $this->attempts() > 1
            ? array_reverse($this->emails)
            : $this->emails;

        foreach ($emails as $email) {
            // A body that changes per attempt, like a signed URL with an expiry time.
            $body = $this->renderAttempt ? "<p>Attempt {$this->attempts()}</p>" : '<p>Hello</p>';

            Mail::mailer('lettermint')->html($body, fn (Message $message) => $message
                ->from('from@example.com')
                ->to($email['to'])
                ->subject($email['subject']));
        }

        if ($this->failFirstAttempt && $this->attempts() === 1) {
            throw new RuntimeException('The step after sending failed.');
        }
    }
}
