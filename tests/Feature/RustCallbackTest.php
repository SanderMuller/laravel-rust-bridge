<?php declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use SanderMuller\LaravelRustBridge\Events\RustCallbackReceived;
use SanderMuller\LaravelRustBridge\RustCallback;

/**
 * Push a job the way a Laravel Rust app does: plain JSON naming RustCallback@fire.
 *
 * @param  array<string, mixed>  $data
 */
function pushFromRust(array $data): void
{
    Queue::connection('database')->pushRaw((string) json_encode([
        'uuid' => (string) Str::uuid(),
        'displayName' => 'rust:callback',
        'job' => RustCallback::class . '@fire',
        'data' => $data,
        'maxTries' => 1,
    ]));
}

it('fires an event for a callback from Rust and deletes the job', function (): void {
    Event::fake([RustCallbackReceived::class]);
    pushFromRust(['name' => 'export.finished', 'data' => ['export_id' => 7]]);

    expect(Artisan::call('queue:work', ['connection' => 'database', '--once' => true]))->toBe(0);

    Event::assertDispatched(
        RustCallbackReceived::class,
        fn (RustCallbackReceived $event): bool => $event->name === 'export.finished' && $event->data === ['export_id' => 7],
    );
    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('defaults the callback data to empty', function (): void {
    Event::fake([RustCallbackReceived::class]);
    pushFromRust(['name' => 'cache.warmed']);

    expect(Artisan::call('queue:work', ['connection' => 'database', '--once' => true]))->toBe(0);

    Event::assertDispatched(RustCallbackReceived::class, fn (RustCallbackReceived $event): bool => $event->data === []);
});

it('fails a callback without a name', function (): void {
    Event::fake([RustCallbackReceived::class]);
    pushFromRust(['data' => ['export_id' => 7]]);

    Artisan::call('queue:work', ['connection' => 'database', '--once' => true]);

    Event::assertNotDispatched(RustCallbackReceived::class);
    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->value('exception'))->toContain('A Rust callback needs a "name" string');
});
