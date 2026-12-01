<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge;

use Illuminate\Contracts\Queue\Job;
use InvalidArgumentException;
use SanderMuller\LaravelRustBridge\Events\RustCallbackReceived;

/**
 * Runs the jobs a Laravel Rust app pushes onto a PHP queue.
 *
 * Rust can't build PHP's serialized command, so it pushes Laravel's plain "Class@method" job:
 *
 *     {"uuid": "..", "displayName": "rust:export.finished",
 *      "job": "SanderMuller\\LaravelRustBridge\\RustCallback@fire",
 *      "data": {"name": "export.finished", "data": {"export_id": 1}}}
 *
 * Each job fires a RustCallbackReceived event. Laravel doesn't delete a plain job after it runs,
 * so fire() does.
 */
final class RustCallback
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public function fire(Job $job, array $data): void
    {
        $name = $data['name'] ?? null;
        $payload = $data['data'] ?? [];

        if (! is_string($name) || $name === '' || ! is_array($payload)) {
            throw new InvalidArgumentException('A Rust callback needs a "name" string and a "data" object, got: ' . json_encode($data));
        }

        /** @var array<string, mixed> $payload */
        event(new RustCallbackReceived($name, $payload));

        $job->delete();
    }
}
