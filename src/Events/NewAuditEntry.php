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

    public function getHandle(): string
    {
        return $this->handle;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getEventTime(): CarbonImmutable
    {
        return $this->eventTime;
    }

    /**
     * @return array{handle: string, payload: array<string, mixed>, created_at: CarbonImmutable}
     */
    public function toArray(): array
    {
        return [
            'handle' => $this->handle,
            'payload' => $this->payload,
            'created_at' => $this->eventTime,
        ];
    }
}
