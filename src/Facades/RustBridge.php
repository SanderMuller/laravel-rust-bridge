<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Facades;

use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static string dispatch(string $job, array<string, mixed> $data = [], ?string $queue = null)
 *
 * @see \SanderMuller\LaravelRustBridge\RustBridge
 */
final class RustBridge extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return \SanderMuller\LaravelRustBridge\RustBridge::class;
    }
}
