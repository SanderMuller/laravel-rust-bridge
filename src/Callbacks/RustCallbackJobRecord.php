<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Callbacks;

use Illuminate\Queue\Jobs\DatabaseJobRecord;

final class RustCallbackJobRecord extends DatabaseJobRecord
{
    public function __construct(DatabaseJobRecord $record)
    {
        $row = clone $record->record;
        $row->payload = CallbackPayload::canonical($row->payload ?? null);

        parent::__construct($row);
    }
}
