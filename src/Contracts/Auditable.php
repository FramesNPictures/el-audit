<?php

namespace Fnp\ElAudit\Contracts;

interface Auditable
{
    /**
     * Returns the name under which the event is recorded, e.g. "order.placed".
     */
    public function getAuditHandle(): string;

    /**
     * Returns the data to be recorded with the event.
     *
     * @return array<string, mixed>
     */
    public function getAuditPayload(): array;
}
