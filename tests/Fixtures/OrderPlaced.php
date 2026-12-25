<?php

namespace Fnp\ElAudit\Tests\Fixtures;

use Fnp\ElAudit\Contracts\Auditable;

class OrderPlaced implements Auditable
{
    public function __construct(
        public readonly int $orderId,
        public readonly int $total,
        public readonly ?int $userId = null,
    ) {
    }

    public function getAuditHandle(): string
    {
        return 'order.placed';
    }

    public function getAuditPayload(): array
    {
        return ['order_id' => $this->orderId, 'total' => $this->total, 'user_id' => $this->userId];
    }
}
