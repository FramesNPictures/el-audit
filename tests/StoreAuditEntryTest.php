<?php

namespace Fnp\ElAudit\Tests;

use Fnp\ElAudit\Events\NewAuditEntry;
use Fnp\ElAudit\Tests\Fixtures\OrderPlaced;
use Fnp\ElAudit\Tests\Fixtures\StoreAuditEntry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

/**
 * Covers the storage example from the README, including a real queue round trip.
 */
class StoreAuditEntryTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.default', 'database');
    }

    public function test_entry_is_stored_by_a_queued_listener_with_the_original_time(): void
    {
        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue');
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Schema::create('audit_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('handle')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->json('payload');
            $table->timestamp('created_at')->index();
        });
        Event::listen(NewAuditEntry::class, StoreAuditEntry::class);

        $this->travelTo('2026-01-02 03:04:05');
        event(new OrderPlaced(7, 1999, 42));
        $this->assertSame(0, DB::table('audit_entries')->count());

        $this->travelTo('2026-01-02 04:00:00');
        Artisan::call('queue:work', ['--once' => true]);

        $row = DB::table('audit_entries')->sole();
        $this->assertSame('order.placed', $row->handle);
        $this->assertSame(42, (int) $row->user_id);
        $this->assertSame(['order_id' => 7, 'total' => 1999], json_decode($row->payload, true));
        $this->assertSame('2026-01-02 03:04:05', $row->created_at);
    }
}
