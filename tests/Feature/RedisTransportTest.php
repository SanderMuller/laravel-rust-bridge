<?php declare(strict_types=1);

use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Redis;
use SanderMuller\LaravelRustBridge\Exceptions\MisconfiguredBridge;
use SanderMuller\LaravelRustBridge\Facades\RustBridge;
use SanderMuller\LaravelRustBridge\Transports\RedisTransport;
use SanderMuller\LaravelRustBridge\Transports\Transport;

/**
 * Rebuild the Redis manager and the bridge on another Redis client.
 */
function useRedisClient(string $client): void
{
    config(['database.redis.client' => $client]);

    foreach (['redis', Transport::class, SanderMuller\LaravelRustBridge\RustBridge::class] as $binding) {
        app()->forgetInstance($binding);
    }

    Facade::clearResolvedInstances();
}

function storedPayload(string $hash, string $id): string
{
    $payload = Redis::connection('rust')->command('hget', [$hash, $id]);

    if (! is_string($payload)) {
        throw new RuntimeException("No payload stored for job [{$id}].");
    }

    return $payload;
}

beforeEach(function (): void {
    // Prefixed leftovers too, so a refused dispatch can be shown to write nothing.
    $redis = Redis::connection('rust');
    $keys = $redis->command('keys', ['*rust-bridge-test*']);

    if (is_array($keys) && $keys !== []) {
        $redis->command('del', $keys);
    }
});

it('writes the job where the Laravel Rust redis driver reads it', function (string $client): void {
    useRedisClient($client);

    $id = RustBridge::dispatch('exports.statistics', ['export_id' => 42], 'rust-bridge-test');

    $redis = Redis::connection('rust');
    [$list, $payloads, $notify] = RedisTransport::keys('rust-bridge-test');

    expect($list)->toBe('queues:{rust-bridge-test}')
        ->and($redis->command('lrange', [$list, 0, -1]))->toBe([$id])
        ->and($redis->command('lrange', [$notify, 0, -1]))->toBe(['1'])
        ->and(json_decode(storedPayload($payloads, $id), true))->toMatchArray([
            'version' => 1,
            'id' => $id,
            'job' => 'exports.statistics',
            'data' => ['export_id' => 42],
        ]);
})->with(['phpredis', 'predis']);

it('returns a UUIDv7 job id', function (): void {
    expect(RustBridge::dispatch('noop', [], 'rust-bridge-test'))
        ->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');
});

it('keeps jobs in dispatch order', function (): void {
    $first = RustBridge::dispatch('noop', [], 'rust-bridge-test');
    $second = RustBridge::dispatch('noop', [], 'rust-bridge-test');

    expect(Redis::connection('rust')->command('lrange', [RedisTransport::keys('rust-bridge-test')[0], 0, -1]))->toBe([$first, $second]);
});

it('uses the configured default queue', function (): void {
    config(['laravel-rust-bridge.queue' => 'rust-bridge-test']);

    $id = RustBridge::dispatch('noop');

    expect(Redis::connection('rust')->command('lrange', [RedisTransport::keys('rust-bridge-test')[0], 0, -1]))->toBe([$id]);
});

it('refuses a Redis connection that prefixes keys', function (string $client, array $config): void {
    /** @var array<string, mixed> $config */
    config($config);
    useRedisClient($client);

    RustBridge::dispatch('noop', [], 'rust-bridge-test');
})->throws(MisconfiguredBridge::class, 'prefixes keys with [pfx:]')->with(['phpredis', 'predis'])->with([
    'in the connection options' => [['database.redis.rust.options.prefix' => 'pfx:']],
    'on the connection itself' => [['database.redis.rust.prefix' => 'pfx:']],
    'in the global options' => [['database.redis.rust.options' => [], 'database.redis.options.prefix' => 'pfx:']],
]);

it('writes nothing when it refuses a prefixed connection', function (): void {
    config(['database.redis.rust.prefix' => 'pfx:']);
    useRedisClient('phpredis');

    expect(fn () => RustBridge::dispatch('noop', [], 'rust-bridge-test'))
        ->toThrow(MisconfiguredBridge::class);

    config(['database.redis.rust.prefix' => null]);
    useRedisClient('phpredis');
    expect(Redis::connection('rust')->command('keys', ['*rust-bridge-test*']))->toBe([]);
});

it('refuses a Redis client it cannot read the prefix of', function (): void {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldNotReceive('command');

    $redis = Mockery::mock(Factory::class);
    $redis->allows('connection')->with('rust')->andReturn($connection);

    new RedisTransport($redis, 'rust')->push('rust-bridge-test', 'id', '{}');
})->throws(MisconfiguredBridge::class, 'The bridge supports phpredis and Predis connections.');

it('rejects an unknown transport', function (): void {
    config(['laravel-rust-bridge.transport' => 'kafka']);

    RustBridge::dispatch('noop');
})->throws(MisconfiguredBridge::class, 'got "kafka"');
