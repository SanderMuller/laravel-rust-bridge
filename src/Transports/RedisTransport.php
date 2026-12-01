<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Transports;

use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Redis\Connections\PhpRedisConnection;

/**
 * Writes jobs the way Laravel Rust's redis driver does (`src/queue/redis.rs`): the payload in a
 * hash under the job id, the id at the end of the queue list, and a token on the `notify` list
 * that wakes a blocked worker. The queue name is a hash tag, so a cluster keeps the keys together.
 */
final readonly class RedisTransport implements Transport
{
    private const string PUSH = <<<'LUA'
        redis.call('hset', KEYS[2], ARGV[1], ARGV[2])
        redis.call('rpush', KEYS[1], ARGV[1])
        redis.call('rpush', KEYS[3], 1)
        LUA;

    public function __construct(private Redis $redis, private string $connection) {}

    public function push(string $queue, string $id, string $payload): void
    {
        $connection = $this->redis->connection($this->connection);
        $arguments = [...self::keys($queue), $id, $payload];

        // phpredis and Predis order EVAL's arguments differently; PhpRedisConnection::eval takes
        // Predis' order, and a Predis connection passes the command straight through.
        if ($connection instanceof PhpRedisConnection) {
            $connection->eval(self::PUSH, 3, ...$arguments);

            return;
        }

        $connection->command('eval', [self::PUSH, 3, ...$arguments]);
    }

    /**
     * @return array{string, string, string} The queue list, the payload hash and the notify list.
     */
    public static function keys(string $queue): array
    {
        return ["queues:{{$queue}}", "queues:{{$queue}}:payloads", "queues:{{$queue}}:notify"];
    }
}
