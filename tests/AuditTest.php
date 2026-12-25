<?php

namespace Fnp\ElAudit\Tests;

use Fnp\ElAudit\Events\NewAuditEntry;
use Fnp\ElAudit\Tests\Fixtures\OrderPlaced;
use Fnp\ElAudit\Tests\Fixtures\OrderPlacedAfterCommit;
use Fnp\ElAudit\Tests\Fixtures\PageViewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

class AuditTest extends TestCase
{
    /** @var list<NewAuditEntry> */
    private array $entries = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(function (NewAuditEntry $entry): void {
            $this->entries[] = $entry;
        });
    }

    public function test_auditable_event_produces_one_audit_entry(): void
    {
        $this->travelTo('2026-01-02 03:04:05');

        event(new OrderPlaced(7, 1999));

        $this->assertCount(1, $this->entries);
        $this->assertSame('order.placed', $this->entries[0]->handle);
        $this->assertSame(['order_id' => 7, 'total' => 1999, 'user_id' => null], $this->entries[0]->payload);
        $this->assertSame('2026-01-02 03:04:05', $this->entries[0]->eventTime->toDateTimeString());
        $this->assertSame($this->entries[0]->handle, $this->entries[0]->getHandle());
        $this->assertSame($this->entries[0]->payload, $this->entries[0]->getPayload());
        $this->assertSame($this->entries[0]->eventTime, $this->entries[0]->getEventTime());
        $this->assertSame([
            'handle' => 'order.placed',
            'payload' => ['order_id' => 7, 'total' => 1999, 'user_id' => null],
            'created_at' => $this->entries[0]->eventTime,
        ], $this->entries[0]->toArray());
    }

    public function test_other_events_are_ignored(): void
    {
        event(new PageViewed);
        event('some.string.event', ['payload']);

        $this->assertSame([], $this->entries);
    }

    public function test_event_is_not_audited_when_its_own_listener_stops_propagation(): void
    {
        Event::listen(OrderPlaced::class, fn () => false);

        event(new OrderPlaced(7, 1999));

        $this->assertSame([], $this->entries);
    }

    public function test_after_commit_event_is_audited_only_when_committed(): void
    {
        DB::beginTransaction();
        event(new OrderPlacedAfterCommit(1, 100));
        DB::rollBack();

        $this->assertSame([], $this->entries);

        DB::transaction(function (): void {
            event(new OrderPlacedAfterCommit(2, 200));
            $this->assertSame([], $this->entries);
        });

        $this->assertCount(1, $this->entries);
        $this->assertSame(2, $this->entries[0]->payload['order_id']);
    }
}
