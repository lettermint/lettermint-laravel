<?php

use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Lettermint\Exceptions\ConflictException;
use Lettermint\Laravel\LettermintServiceProvider;
use Lettermint\Laravel\Tests\Support\Jobs\SendEmails;
use Lettermint\Laravel\Tests\Support\Mail\DocumentSigned;
use Lettermint\Laravel\Tests\Support\RecordingHttpClient;
use Symfony\Component\Mailer\Exception\TransportException;

/*
 * These tests run jobs on the database queue with a real queue worker, so a
 * failed job is retried the way it is in production.
 */

beforeEach(function () {
    $this->http = new RecordingHttpClient;
    app()->instance(LettermintServiceProvider::HTTP_CLIENT, $this->http->client());
    config()->set('lettermint.token', 'test-token');
    config()->set('mail.default', 'lettermint');
    config()->set('mail.mailers.lettermint', ['transport' => 'lettermint', 'idempotency' => true]);
    config()->set('queue.default', 'database');
    config()->set('queue.connections.database', [
        'driver' => 'database',
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
    ]);

    Schema::create('jobs', function ($table) {
        $table->bigIncrements('id');
        $table->string('queue')->index();
        $table->longText('payload');
        $table->unsignedTinyInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });
});

function runQueuedJobs(int $times = 1): void
{
    for ($i = 0; $i < $times; $i++) {
        app('queue.worker')->runNextJob('database', 'default', new WorkerOptions(maxTries: 2));
    }
}

/**
 * @return list<string|null>
 */
function sentKeys(RecordingHttpClient $http): array
{
    return array_map(fn (array $request) => $request['headers']['Idempotency-Key'] ?? null, $http->requests);
}

it('sends every attempt of a retried job with the same keys', function () {
    SendEmails::dispatch([
        ['to' => 'anna@example.com', 'subject' => 'Your document'],
        ['to' => 'ben@example.com', 'subject' => 'Your document'],
    ], failFirstAttempt: true);

    runQueuedJobs(2);

    [$anna, $ben, $annaRetry, $benRetry] = sentKeys($this->http);

    expect($this->http->requests)->toHaveCount(4)
        ->and($anna)->toBeString()->not->toBe($ben)
        ->and($annaRetry)->toBe($anna)
        ->and($benRetry)->toBe($ben);
});

it('keeps the key of each recipient when a retry sends in another order', function () {
    SendEmails::dispatch([
        ['to' => 'anna@example.com', 'subject' => 'Your document'],
        ['to' => 'ben@example.com', 'subject' => 'Your document'],
    ], failFirstAttempt: true, reverseOnRetry: true);

    runQueuedJobs(2);

    [$anna, $ben, $benRetry, $annaRetry] = sentKeys($this->http);

    expect($annaRetry)->toBe($anna)
        ->and($benRetry)->toBe($ben);
});

it('gives each email of a job to the same recipient its own key', function () {
    SendEmails::dispatch([
        ['to' => 'anna@example.com', 'subject' => 'Your document'],
        ['to' => 'anna@example.com', 'subject' => 'Your document'],
    ], failFirstAttempt: true);

    runQueuedJobs(2);

    [$first, $second, $firstRetry, $secondRetry] = sentKeys($this->http);

    expect($second)->not->toBe($first)
        ->and($firstRetry)->toBe($first)
        ->and($secondRetry)->toBe($second);
});

it('gives the same email sent by two jobs different keys', function () {
    // For example a customer who signs the same document type twice, or an
    // invitation that is sent again: same text, but a new send.
    $email = [['to' => 'anna@example.com', 'subject' => 'Your document']];
    SendEmails::dispatch($email);
    SendEmails::dispatch($email);

    runQueuedJobs(2);

    [$first, $second] = sentKeys($this->http);

    expect($this->http->requests[0]['data'])->toBe($this->http->requests[1]['data'])
        ->and($first)->toBeString()->not->toBe($second);
});

it('explains a conflict when a retry renders the email differently', function () {
    $exceptions = [];
    Event::listen(JobExceptionOccurred::class, function (JobExceptionOccurred $event) use (&$exceptions) {
        $exceptions[] = $event->exception;
    });

    $this->http->respondWith(['message_id' => '123', 'status' => 'pending']);
    $this->http->respondWithError(409, ['message' => 'This idempotency key has already been used on a request with a different payload.']);

    SendEmails::dispatch([['to' => 'anna@example.com', 'subject' => 'Your document']], failFirstAttempt: true, renderAttempt: true);

    runQueuedJobs(2);

    [$first, $retry] = sentKeys($this->http);
    $exception = $exceptions[1];

    expect($retry)->toBe($first)
        ->and($exception)->toBeInstanceOf(TransportException::class)
        ->and($exception->getCode())->toBe(409)
        ->and($exception->getPrevious())->toBeInstanceOf(ConflictException::class)
        ->and($exception->getMessage())->toContain('An earlier attempt of this queued job already used its automatic idempotency key');
});

it('sends a queued mailable with an automatic key', function () {
    Mail::to('anna@example.com')->queue(new DocumentSigned);

    runQueuedJobs();

    expect(sentKeys($this->http))->toHaveCount(1)
        ->and(sentKeys($this->http)[0])->toBeString();
});

it('sends without an automatic key outside a queue job', function () {
    Mail::mailer('lettermint')->html('<p>Hello</p>', fn ($message) => $message
        ->from('from@example.com')
        ->to('anna@example.com')
        ->subject('Your document'));

    expect($this->http->lastRequest()['headers'])->toBe([]);
});

it('sends without an automatic key after a job has finished', function () {
    SendEmails::dispatch([['to' => 'anna@example.com', 'subject' => 'Your document']]);
    runQueuedJobs();

    Mail::mailer('lettermint')->html('<p>Hello</p>', fn ($message) => $message
        ->from('from@example.com')
        ->to('anna@example.com')
        ->subject('Your document'));

    expect(sentKeys($this->http)[0])->toBeString()
        ->and(sentKeys($this->http)[1])->toBeNull();
});

it('prefers an Idempotency-Key header over the automatic key in a job', function () {
    Mail::to('anna@example.com')->queue(new DocumentSigned(idempotencyKey: 'document-42'));

    runQueuedJobs();

    expect(sentKeys($this->http))->toBe(['document-42']);
});
