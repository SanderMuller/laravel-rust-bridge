<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge;

use Illuminate\Support\Str;
use SanderMuller\LaravelRustBridge\Transports\Transport;

final readonly class RustBridge
{
    public function __construct(private Transport $transport, private string $defaultQueue) {}

    /**
     * Queue a job for the Laravel Rust worker.
     *
     * @param  string  $job  The name the Rust job sets with `#[job(name = "..")]`.
     * @param  array<string, mixed>  $data  The Rust job struct's fields. Send ids, not records.
     * @return string The job id, a UUIDv7.
     */
    public function dispatch(string $job, array $data = [], ?string $queue = null): string
    {
        $id = (string) Str::uuid7();

        $this->transport->push($queue ?? $this->defaultQueue, $id, Payload::encode($id, $job, $data));

        return $id;
    }
}
