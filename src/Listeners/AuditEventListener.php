<?php

namespace Fnp\ElAudit\Listeners;

use Fnp\ElAudit\Contracts\Auditable;
use Fnp\ElAudit\Events\NewAuditEntry;
use Illuminate\Contracts\Events\Dispatcher;

class AuditEventListener
{
    public function __construct(private readonly Dispatcher $events)
    {
    }

    public function handle(Auditable $event): void
    {
        $this->events->dispatch(
            new NewAuditEntry($event->getAuditHandle(), $event->getAuditPayload())
        );
    }
}
