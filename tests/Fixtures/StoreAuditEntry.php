<?php

namespace Fnp\ElAudit\Tests\Fixtures;

use Fnp\ElAudit\Events\NewAuditEntry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

class StoreAuditEntry implements ShouldQueue
{
    public function handle(NewAuditEntry $entry): void
    {
        DB::table('audit_entries')->insert([
            'handle' => $entry->handle,
            'payload' => json_encode($entry->payload, JSON_THROW_ON_ERROR),
            'event_time' => $entry->eventTime,
        ]);
    }
}
