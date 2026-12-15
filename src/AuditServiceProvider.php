<?php

namespace Fnp\ElAudit;

use Fnp\ElAudit\Contracts\Auditable;
use Fnp\ElAudit\Listeners\AuditEventListener;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        // Laravel also calls listeners registered for the interfaces an event
        // implements, so this single registration covers every Auditable event.
        $events->listen(Auditable::class, AuditEventListener::class);
    }
}
