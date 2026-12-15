<?php

namespace Fnp\ElAudit\Tests\Fixtures;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderPlacedAfterCommit extends OrderPlaced implements ShouldDispatchAfterCommit
{
}
