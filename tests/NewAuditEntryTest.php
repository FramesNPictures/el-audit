<?php

namespace Fnp\ElAudit\Tests;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Fnp\ElAudit\Events\NewAuditEntry;
use InvalidArgumentException;

class NewAuditEntryTest extends TestCase
{
    public function test_extract_integer_removes_and_casts_the_property(): void
    {
        $entry = new NewAuditEntry('order.placed', ['user_id' => '7', 'total' => 1999]);

        $this->assertSame(7, $entry->extractPayloadInteger('user_id'));
        $this->assertSame(1999, $entry->extractPayloadInteger('total'));
        $this->assertSame([], $entry->getPayload());
    }

    public function test_extract_string_removes_and_casts_the_property(): void
    {
        $entry = new NewAuditEntry('order.placed', ['ref' => 123, 'name' => 'abc', 'total' => 1]);

        $this->assertSame('123', $entry->extractPayloadString('ref'));
        $this->assertSame('abc', $entry->extractPayloadString('name'));
        $this->assertSame(['total' => 1], $entry->getPayload());
    }

    public function test_extract_timestamp_removes_and_casts_the_property(): void
    {
        $entry = new NewAuditEntry('order.placed', [
            'paid_at' => '2026-01-02 03:04:05',
            'shipped_at' => new DateTimeImmutable('2026-01-03 00:00:00'),
            'unix' => 0,
        ]);

        $paidAt = $entry->extractPayloadTimestamp('paid_at');
        $this->assertInstanceOf(CarbonImmutable::class, $paidAt);
        $this->assertSame('2026-01-02 03:04:05', $paidAt->toDateTimeString());
        $this->assertSame('2026-01-03 00:00:00', $entry->extractPayloadTimestamp('shipped_at')?->toDateTimeString());
        $this->assertSame(0, $entry->extractPayloadTimestamp('unix')?->getTimestamp());
        $this->assertSame([], $entry->getPayload());
    }

    public function test_missing_or_null_property_returns_null(): void
    {
        $entry = new NewAuditEntry('order.placed', ['user_id' => null, 'total' => 1]);

        $this->assertNull($entry->extractPayloadInteger('user_id'));
        $this->assertNull($entry->extractPayloadString('missing'));
        $this->assertNull($entry->extractPayloadTimestamp('missing'));
        $this->assertSame(['total' => 1], $entry->getPayload());
    }

    public function test_invalid_value_throws_and_keeps_the_property(): void
    {
        $entry = new NewAuditEntry('order.placed', ['user_id' => 'abc']);

        try {
            $entry->extractPayloadInteger('user_id');
            $this->fail('Expected an exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Payload property "user_id" of "order.placed" is not an integer.', $e->getMessage());
        }

        $this->assertSame(['user_id' => 'abc'], $entry->getPayload());
    }

    public function test_non_scalar_string_throws(): void
    {
        $entry = new NewAuditEntry('order.placed', ['tags' => ['a']]);

        $this->expectExceptionMessage('Payload property "tags" of "order.placed" is not a string.');
        $entry->extractPayloadString('tags');
    }

    public function test_unparsable_timestamp_throws(): void
    {
        $entry = new NewAuditEntry('order.placed', ['paid_at' => 'not a date']);

        $this->expectExceptionMessage('Payload property "paid_at" of "order.placed" is not a timestamp.');
        $entry->extractPayloadTimestamp('paid_at');
    }
}
