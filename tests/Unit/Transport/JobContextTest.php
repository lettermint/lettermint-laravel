<?php

use Illuminate\Contracts\Queue\Job;
use Lettermint\Laravel\Transport\JobContext;

function fakeJob(?string $uuid): Job
{
    $job = Mockery::mock(Job::class);
    $job->shouldReceive('uuid')->andReturn($uuid);

    return $job;
}

it('gives no key outside a job', function () {
    expect((new JobContext)->nextKey('anna'))->toBeNull();
});

it('gives no key in a job without a UUID', function () {
    $context = new JobContext;
    $context->start(fakeJob(null));

    expect($context->nextKey('anna'))->toBeNull();
});

it('counts the sends per identity and starts again in each attempt', function () {
    $context = new JobContext;
    $job = fakeJob('job-1');

    $context->start($job);
    $first = [$context->nextKey('anna'), $context->nextKey('anna'), $context->nextKey('ben')];
    $context->finish($job);

    $context->start($job);
    $retry = [$context->nextKey('ben'), $context->nextKey('anna'), $context->nextKey('anna')];
    $context->finish($job);

    expect(array_unique($first))->toHaveCount(3)
        ->and($retry)->toBe([$first[2], $first[0], $first[1]])
        ->and($context->nextKey('anna'))->toBeNull();
});

it('returns to the outer job when a job that ran inside it finishes', function () {
    $context = new JobContext;
    $outer = fakeJob('outer');
    $inner = fakeJob('inner');

    $context->start($outer);
    $beforeInner = $context->nextKey('anna');
    $context->start($inner);
    $insideInner = $context->nextKey('anna');
    $context->finish($inner);
    $afterInner = $context->nextKey('anna');

    $fresh = new JobContext;
    $fresh->start($outer);

    expect($insideInner)->not->toBe($beforeInner)
        ->and([$fresh->nextKey('anna'), $fresh->nextKey('anna')])->toBe([$beforeInner, $afterInner]);
});

it('also removes a job whose end was missed when the job below it finishes', function () {
    $context = new JobContext;
    $outer = fakeJob('outer');

    $context->start($outer);
    $context->start(fakeJob('missed'));
    $context->finish($outer);

    expect($context->nextKey('anna'))->toBeNull();
});
