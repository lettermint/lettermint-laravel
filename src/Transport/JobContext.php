<?php

namespace Lettermint\Laravel\Transport;

use Illuminate\Contracts\Queue\Job;

/**
 * Tracks the queue job that runs in this process, so that the transport can
 * give each email a key that stays the same when the job is retried.
 *
 * A queue worker runs one job at a time, but a job can push a job to the sync
 * queue, which runs inside it. The running jobs are therefore kept as a stack.
 */
final class JobContext
{
    /**
     * @var list<array{uuid: ?string, sends: array<string, int>}>
     */
    private array $jobs = [];

    public function start(Job $job): void
    {
        $this->jobs[] = ['uuid' => $job->uuid(), 'sends' => []];
    }

    public function finish(Job $job): void
    {
        $uuid = $job->uuid();

        // Also remove the jobs above it: their end was missed.
        for ($index = count($this->jobs) - 1; $index >= 0; $index--) {
            if ($this->jobs[$index]['uuid'] === $uuid) {
                array_splice($this->jobs, $index);

                return;
            }
        }
    }

    /**
     * The key for the next email to these recipients in the running job, or
     * null outside a job.
     *
     * The key contains the job UUID, which stays the same in every attempt of
     * the job, and a count of the emails that the job sent to the same sender
     * and recipients before. Each attempt starts the count again, so the n-th
     * email to the same recipients gets the same key in every attempt.
     */
    public function nextKey(string $identity): ?string
    {
        $index = array_key_last($this->jobs);

        if ($index === null || $this->jobs[$index]['uuid'] === null) {
            return null;
        }

        $count = $this->jobs[$index]['sends'][$identity] ?? 0;
        $this->jobs[$index]['sends'][$identity] = $count + 1;

        return hash('sha256', serialize([$this->jobs[$index]['uuid'], $identity, $count]));
    }
}
