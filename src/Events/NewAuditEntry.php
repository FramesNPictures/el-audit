<?php

namespace Fnp\ElAudit\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;

/**
 * Dispatched for every Auditable event. Listen to it to store the entry.
 *
 * @implements Arrayable<string, mixed>
 */
class NewAuditEntry implements Arrayable
{
    public readonly CarbonImmutable $eventTime;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $handle,
        public readonly array $payload,
    ) {
        $this->eventTime = CarbonImmutable::now();
    }

    /**
     * @return array{handle: string, payload: array<string, mixed>, event_time: CarbonImmutable}
     */
    public function toArray(): array
    {
        return [
            'handle' => $this->handle,
            'payload' => $this->payload,
            'event_time' => $this->eventTime,
        ];
    }
}
