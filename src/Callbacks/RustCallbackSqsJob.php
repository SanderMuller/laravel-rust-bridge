<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Callbacks;

use Illuminate\Queue\Jobs\SqsJob;
use Override;

final class RustCallbackSqsJob extends SqsJob
{
    private ?string $callbackBody = null;

    #[Override]
    public function getRawBody(): string
    {
        return $this->callbackBody ??= CallbackPayload::canonical($this->job['Body'] ?? null);
    }
}
