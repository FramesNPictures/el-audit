# Laravel Audit

[![Tests](https://github.com/FramesNPictures/el-audit/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/FramesNPictures/el-audit/actions/workflows/tests.yml?query=branch%3Amaster)

Mark any Laravel event as auditable and receive a uniform `NewAuditEntry` event each time it is dispatched. You decide where the entry goes: a database table, a log file, an external service.

```
OrderPlaced (implements Auditable)  ──▶  AuditEventListener  ──▶  NewAuditEntry  ──▶  your listener
```

The package has no tables, configuration or models of its own.

## Requirements

- Laravel 12 (PHP 8.2+) or Laravel 13 (PHP 8.3+)

## Installation

```bash
composer require framesnpictures/el-audit
```

The service provider is discovered automatically. If you have disabled package discovery, add `Fnp\ElAudit\AuditServiceProvider::class` to `bootstrap/providers.php`.

## Usage

### 1. Make an event auditable

Implement `Fnp\ElAudit\Contracts\Auditable`. There is nothing to register.

```php
namespace App\Events;

use App\Models\Order;
use Fnp\ElAudit\Contracts\Auditable;
use Illuminate\Foundation\Events\Dispatchable;

class OrderPlaced implements Auditable
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly ?int $userId,
    ) {
    }

    public function getAuditHandle(): string
    {
        return 'order.placed';
    }

    public function getAuditPayload(): array
    {
        return [
            'order_id' => $this->order->id,
            'total' => $this->order->total,
            'user_id' => $this->userId,
        ];
    }
}
```

Dispatch it as usual:

```php
OrderPlaced::dispatch($order, auth()->id());
```

### 2. Handle the audit entry

Every auditable event results in a `Fnp\ElAudit\Events\NewAuditEntry`:

| Getter           | Property    | Type              | Description                           |
|------------------|-------------|-------------------|---------------------------------------|
| `getHandle()`    | `handle`    | `string`          | Value returned by `getAuditHandle()`  |
| `getPayload()`   | `payload`   | `array`           | Value returned by `getAuditPayload()` |
| `getEventTime()` | `eventTime` | `CarbonImmutable` | When the entry was created            |

The properties are public, so you can use either form. `handle` and `eventTime` are read-only.

To move a payload value into a column of its own, extract it. Each method removes the key from the payload and returns the value cast to its type:

| Method                           | Returns            | Accepts                                              |
|----------------------------------|--------------------|------------------------------------------------------|
| `extractPayloadInteger($key)`    | `?int`             | Integers and whole-number strings, such as `'7'`     |
| `extractPayloadString($key)`     | `?string`          | Scalars and `Stringable` objects                     |
| `extractPayloadTimestamp($key)`  | `?CarbonImmutable` | `DateTimeInterface`, Unix timestamps and date strings |

A missing key or a `null` value returns `null`. A value that cannot be cast throws an `InvalidArgumentException` and stays in the payload.

`toArray()` returns the same data under the keys `handle`, `payload` and `created_at`.

## Examples

### Store entries in the database

Create a migration:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_entries', function (Blueprint $table) {
            $table->id();
            $table->string('handle')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->json('payload');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_entries');
    }
};
```

Add a listener in `app/Listeners`, where Laravel discovers it automatically:

```php
namespace App\Listeners;

use Fnp\ElAudit\Events\NewAuditEntry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

class StoreAuditEntry implements ShouldQueue
{
    public function handle(NewAuditEntry $entry): void
    {
        DB::table('audit_entries')->insert([
            'handle' => $entry->getHandle(),
            'user_id' => $entry->extractPayloadInteger('user_id'),
            'payload' => json_encode($entry->getPayload(), JSON_THROW_ON_ERROR),
            'created_at' => $entry->getEventTime(),
        ]);
    }
}
```

`user_id` gets its own column, so you can index and query it, and is left out of `payload`. Extract the values before calling `getPayload()`, which returns what is left.

`ShouldQueue` is optional. With it, the entry is written by a queue worker and `created_at` still holds the original time. Remove it to write the entry immediately.

### Write entries to a log

In the `boot` method of a service provider:

```php
use Fnp\ElAudit\Events\NewAuditEntry;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen(function (NewAuditEntry $entry) {
    Log::info($entry->getHandle(), $entry->getPayload());
});
```

### Audit Eloquent model changes

Map the model event to an auditable event class with `$dispatchesEvents`:

```php
namespace App\Models;

use App\Events\UserDeleted;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $dispatchesEvents = [
        'deleted' => UserDeleted::class,
    ];
}
```

```php
namespace App\Events;

use App\Models\User;
use Fnp\ElAudit\Contracts\Auditable;

class UserDeleted implements Auditable
{
    public function __construct(public readonly User $user)
    {
    }

    public function getAuditHandle(): string
    {
        return 'user.deleted';
    }

    public function getAuditPayload(): array
    {
        return ['user_id' => $this->user->id];
    }
}
```

## Good to know

- **Payloads should be plain data.** Use scalars and arrays rather than models, and leave out passwords, tokens and other secrets.
- **Capture the user in the event.** A queued listener runs without the original request, so `auth()` and `request()` are not available there. Put what you need in the payload.
- **Transactions.** Events are audited as soon as they are dispatched, even if a surrounding transaction is later rolled back. Implement `Illuminate\Contracts\Events\ShouldDispatchAfterCommit` on the event to audit it only after the commit.
- **Stopped events are not audited.** Laravel calls listeners of the event class before listeners of its interfaces. If one of the former returns `false`, propagation stops and no entry is created.
- **Errors are not swallowed.** An exception thrown while building the payload, or by a non-queued listener, reaches the code that dispatched the event.

## Testing

```bash
composer install
composer test
```
