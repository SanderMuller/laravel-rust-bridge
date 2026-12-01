<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\Factory as Queue;
use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Database\DatabaseManager;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\ServiceProvider;
use Override;
use SanderMuller\LaravelRustBridge\Callbacks\RustCallbackConnector;
use SanderMuller\LaravelRustBridge\Exceptions\MisconfiguredBridge;
use SanderMuller\LaravelRustBridge\Transports\RedisTransport;
use SanderMuller\LaravelRustBridge\Transports\SqsTransport;
use SanderMuller\LaravelRustBridge\Transports\Transport;

final class LaravelRustBridgeServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/laravel-rust-bridge.php', 'laravel-rust-bridge');

        $this->app->singleton(Transport::class, fn (Application $app): Transport => $this->transport($app));

        $this->app->singleton(RustBridge::class, fn (Application $app): RustBridge => new RustBridge(
            $app->make(Transport::class),
            $app->make(Config::class)->string('laravel-rust-bridge.queue'),
        ));
    }

    public function boot(): void
    {
        $this->callAfterResolving('queue', function (QueueManager $queue, Application $app): void {
            $queue->addConnector('rust-callbacks', fn (): RustCallbackConnector => new RustCallbackConnector($app->make(DatabaseManager::class)));
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/laravel-rust-bridge.php' => config_path('laravel-rust-bridge.php'),
            ], 'laravel-rust-bridge-config');

            $this->publishesMigrations([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'laravel-rust-bridge-migrations');
        }
    }

    private function transport(Application $app): Transport
    {
        $config = $app->make(Config::class);

        return match ($transport = $config->get('laravel-rust-bridge.transport')) {
            'redis' => new RedisTransport($app->make(Redis::class), $config->string('laravel-rust-bridge.redis.connection')),
            'sqs' => new SqsTransport($app->make(Queue::class), $config->string('laravel-rust-bridge.sqs.connection')),
            default => throw MisconfiguredBridge::unknownTransport($transport),
        };
    }
}
