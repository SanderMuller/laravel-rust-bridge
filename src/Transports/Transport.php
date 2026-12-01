<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Transports;

interface Transport
{
    public function push(string $queue, string $id, string $payload): void;
}
