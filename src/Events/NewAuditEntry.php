<?php

namespace Fnp\ElAudit\Events;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use Stringable;
use Throwable;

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
        public array $payload,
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
     * Remove the key from the payload and return it as an integer, or null when missing or null.
     *
     * @throws InvalidArgumentException when the value is not an integer
     */
    public function extractPayloadInteger(string $key): ?int
    {
        return $this->extract($key, function (mixed $value): ?int {
            if (is_int($value)) {
                return $value;
            }

            $int = is_string($value) || is_float($value)
                ? filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE)
                : null;

            return is_int($int) ? $int : null;
        }, 'an integer');
    }

    /**
     * Remove the key from the payload and return it as a string, or null when missing or null.
     *
     * @throws InvalidArgumentException when the value is not a scalar or Stringable
     */
    public function extractPayloadString(string $key): ?string
    {
        return $this->extract($key, function (mixed $value): ?string {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            return is_scalar($value) || $value instanceof Stringable ? (string) $value : null;
        }, 'a string');
    }

    /**
     * Remove the key from the payload and return it as a timestamp, or null when missing or null.
     * Accepts DateTimeInterface, a Unix timestamp or a date string.
     *
     * @throws InvalidArgumentException when the value is not a valid timestamp
     */
    public function extractPayloadTimestamp(string $key): ?CarbonImmutable
    {
        return $this->extract($key, function (mixed $value): ?CarbonImmutable {
            try {
                return match (true) {
                    $value instanceof DateTimeInterface => CarbonImmutable::instance($value),
                    is_int($value), is_float($value) => CarbonImmutable::createFromTimestamp($value),
                    is_string($value) && $value !== '' => CarbonImmutable::parse($value),
                    default => null,
                };
            } catch (Throwable) {
                return null;
            }
        }, 'a timestamp');
    }

    /**
     * @template T
     *
     * @param  callable(mixed): (T|null)  $cast  returns null when the value cannot be cast
     * @return T|null
     */
    private function extract(string $key, callable $cast, string $expected): mixed
    {
        if (! array_key_exists($key, $this->payload)) {
            return null;
        }

        $value = $this->payload[$key];

        if ($value === null) {
            unset($this->payload[$key]);

            return null;
        }

        $result = $cast($value);

        if ($result === null) {
            throw new InvalidArgumentException(
                sprintf('Payload property "%s" of "%s" is not %s.', $key, $this->handle, $expected)
            );
        }

        unset($this->payload[$key]);

        return $result;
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
