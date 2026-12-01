<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Exceptions;

use InvalidArgumentException;

final class MisconfiguredBridge extends InvalidArgumentException
{
    public static function unknownTransport(mixed $transport): self
    {
        return new self(sprintf('laravel-rust-bridge.transport must be "redis" or "sqs", got %s.', json_encode($transport, JSON_THROW_ON_ERROR)));
    }

    public static function prefixedRedis(string $connection, string $prefix): self
    {
        return new self("Redis connection [{$connection}] prefixes keys with [{$prefix}], but Laravel Rust reads unprefixed queue keys. Set 'options' => ['prefix' => ''] on it.");
    }

    public static function notSqs(string $connection): self
    {
        return new self("Queue connection [{$connection}] isn't an SQS connection.");
    }
}
