# Laravel Rust Bridge

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sandermuller/laravel-rust-bridge.svg?style=flat-square)](https://packagist.org/packages/sandermuller/laravel-rust-bridge)
[![Tests](https://img.shields.io/github/actions/workflow/status/sandermuller/laravel-rust-bridge/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/sandermuller/laravel-rust-bridge/actions/workflows/run-tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/sandermuller/laravel-rust-bridge.svg?style=flat-square)](https://packagist.org/packages/sandermuller/laravel-rust-bridge)
[![License](https://img.shields.io/packagist/l/sandermuller/laravel-rust-bridge.svg?style=flat-square)](LICENSE)

Queue jobs from a Laravel PHP app for a [Laravel Rust](https://laravel.com/rust) worker, and handle the jobs that worker sends back.

Laravel Rust's queue workers don't run PHP's jobs. A PHP job holds a `serialize()`d object, and Laravel Rust reads its own JSON payload. This package writes that payload, so a PHP app can hand one piece of work to Rust and keep everything else in PHP.

```php
use SanderMuller\LaravelRustBridge\Facades\RustBridge;

RustBridge::dispatch('exports.statistics', ['export_id' => $export->id]);
```

```rust
#[derive(Queueable)]
pub struct ExportStatistics {
    pub export_id: i64,
}

#[job(name = "exports.statistics")]
impl ExportStatistics {
    pub async fn handle(self) -> laravel::Result<()> {
        // ...
        Ok(())
    }
}
```

> [!WARNING]
> Laravel Rust is in beta, and its payload format is internal to the framework. This package writes payload version 1, which `laravel-rust` 0.1.x reads. Pin the crate to an exact version (`laravel-rust = "=0.1.3"`) and upgrade both sides together. If the format changes, the worker fails the job with "queued in payload format 1, which this application can't read" instead of misreading it.

## Requirements

- PHP 8.4+, Laravel 12 or 13
- A Laravel Rust app on `laravel-rust` 0.1.x, with its `redis` or `sqs` feature
- For Redis: phpredis or Predis

## Installation

```bash
composer require sandermuller/laravel-rust-bridge
php artisan vendor:publish --tag=laravel-rust-bridge-config
```

## Configuration

### Redis

Laravel Rust reads its queue from unprefixed keys (`queues:{name}`), and Laravel PHP prefixes Redis keys by default. Add a connection without a prefix to `config/database.php`, on the Redis database the worker reads:

```php
'redis' => [
    // ...

    'rust' => [
        'url' => env('RUST_REDIS_URL'),
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', '6379'),
        'database' => env('RUST_REDIS_DB', '5'),
        'options' => ['prefix' => ''],
    ],
],
```

The bridge throws a `MisconfiguredBridge` exception if the connection would prefix keys, because the worker would never see those jobs.

On the Rust side, point `REDIS_URL` and `REDIS_DB` at the same database and set `QUEUE_CONNECTION=redis`.

### SQS

Set `RUST_BRIDGE_TRANSPORT=sqs`. The bridge sends through your PHP app's `sqs` queue connection, so queue names resolve against its `prefix` and `suffix` like any other job. Give the Rust worker its own queues; it fails any PHP job it receives.

Laravel's SQS overflow (`overflow.enabled` on the connection) rewrites large payloads into a cache pointer that Laravel Rust can't read. Keep job data small: send ids, not records.

### Options

| Key | Env | Default |
|---|---|---|
| `transport` | `RUST_BRIDGE_TRANSPORT` | `redis` |
| `queue` | `RUST_BRIDGE_QUEUE` | `default` |
| `redis.connection` | `RUST_BRIDGE_REDIS_CONNECTION` | `rust` |
| `sqs.connection` | `RUST_BRIDGE_SQS_CONNECTION` | `sqs` |

## Dispatching jobs to Rust

```php
$id = RustBridge::dispatch('exports.statistics', ['export_id' => 42]);
$id = RustBridge::dispatch('imports.viewers', ['import_id' => 7], queue: 'rust-imports');
```

- `job` is the name in the Rust job's `#[job(name = "..")]`. Always set a stable name on the Rust side: without one, the name is the Rust module path, and renaming the module breaks every job PHP sends.
- `data` becomes the Rust job struct's fields. The keys must match the field names, and the values must decode into the field types.
- `dispatch()` returns the job id, a UUIDv7, which is the id the Rust worker logs.

You can also inject `SanderMuller\LaravelRustBridge\RustBridge` instead of using the facade.

Not supported yet: delays, chains and batches.

## Handling jobs from Rust

Rust can't build a PHP job either, but Laravel PHP still runs plain `"Class@method"` jobs. A Rust job pushes one naming this package's `RustCallback`, and the package fires a `RustCallbackReceived` event:

```php
use SanderMuller\LaravelRustBridge\Events\RustCallbackReceived;

Event::listen(function (RustCallbackReceived $event): void {
    if ($event->name === 'export.finished') {
        ExportFinished::dispatch(Export::findOrFail($event->data['export_id']));
    }
});
```

The payload the Rust side pushes onto the PHP queue:

```json
{
    "uuid": "a UUID",
    "displayName": "rust:export.finished",
    "job": "SanderMuller\\LaravelRustBridge\\RustCallback@fire",
    "data": { "name": "export.finished", "data": { "export_id": 42 } },
    "maxTries": 3
}
```

With PHP on the database queue, insert it into PHP's `jobs` table. Laravel PHP stores Unix-second timestamps there:

```rust
use laravel::{db, str};

async fn export_finished(export_id: i64) -> laravel::Result<()> {
    let php = db::connection("php")?;
    let payload = serde_json::json!({
        "uuid": str::uuid().to_string(),
        "displayName": "rust:export.finished",
        "job": "SanderMuller\\LaravelRustBridge\\RustCallback@fire",
        "data": { "name": "export.finished", "data": { "export_id": export_id } },
        "maxTries": 3,
    })
    .to_string();
    let now = laravel::now().timestamp().as_second();

    db::query!(
        php,
        "INSERT INTO jobs (queue, payload, attempts, reserved_at, available_at, created_at) VALUES ('default', {payload}, 0, NULL, {now}, {now})"
    )
    .insert()
    .await?;

    Ok(())
}
```

With PHP on SQS, send the same JSON as the message body of a PHP queue. A callback without a `name` fails, and lands in PHP's failed jobs.

## Testing

```bash
composer test
```

The Redis tests need a Redis server on `127.0.0.1:6379` and use database 15. Set `REDIS_HOST`, `REDIS_PORT` or `RUST_BRIDGE_TEST_REDIS_DB` to change that.

## License

MIT. See [LICENSE](LICENSE).
