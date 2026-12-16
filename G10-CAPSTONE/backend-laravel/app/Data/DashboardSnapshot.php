<?php

namespace App\Data;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Traversable;
use UnexpectedValueException;

final readonly class DashboardSnapshot
{
    public function __construct(
        public ?object $event,
        public ?object $latestBroadcast,
        public array $barangayProfile,
        public array $households,
        public ?array $dispatch = null,
        public ?array $weather = null,
        public ?array $requests = null,
        public ?array $map = null,
        public ?array $recentActivity = null,
    ) {}

    public function toCacheArray(): array
    {
        return [
            'event' => self::normalize($this->event),
            'latestBroadcast' => self::normalize($this->latestBroadcast),
            'barangayProfile' => self::normalize($this->barangayProfile),
            'households' => self::normalize($this->households),
            'dispatch' => self::normalize($this->dispatch),
            'weather' => self::normalize($this->weather),
            'requests' => self::normalize($this->requests),
            'map' => self::normalize($this->map),
            'recentActivity' => self::normalize($this->recentActivity),
        ];
    }

    public static function fromCacheArray(array $data): self
    {
        $keys = [
            'event',
            'latestBroadcast',
            'barangayProfile',
            'households',
            'dispatch',
            'weather',
            'requests',
            'map',
            'recentActivity',
        ];
        foreach ($keys as $key) {
            if (! array_key_exists($key, $data)) {
                throw new UnexpectedValueException("Cached dashboard snapshot is missing [$key].");
            }
        }

        return new self(
            self::restoreObject($data['event'], 'event'),
            self::restoreObject($data['latestBroadcast'], 'latestBroadcast'),
            self::restoreArray($data['barangayProfile'], 'barangayProfile'),
            self::restoreArray($data['households'], 'households'),
            self::restoreNullableArray($data['dispatch'], 'dispatch'),
            self::restoreNullableArray($data['weather'], 'weather'),
            self::restoreNullableArray($data['requests'], 'requests'),
            self::restoreNullableArray($data['map'], 'map'),
            self::restoreNullableArray($data['recentActivity'], 'recentActivity'),
        );
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof Arrayable) {
            return self::normalize($value->toArray());
        }

        if ($value instanceof JsonSerializable) {
            return self::normalize($value->jsonSerialize());
        }

        if ($value instanceof Traversable) {
            return self::normalize(iterator_to_array($value));
        }

        if (is_object($value)) {
            return self::normalize(get_object_vars($value));
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::normalize($item);
            }
        }

        return $value;
    }

    private static function restoreObject(mixed $value, string $key): ?object
    {
        if ($value === null || is_object($value)) {
            return $value;
        }

        if (is_array($value)) {
            return (object) $value;
        }

        throw new UnexpectedValueException("Cached dashboard field [$key] must be an object, array, or null.");
    }

    private static function restoreArray(mixed $value, string $key): array
    {
        if (! is_array($value)) {
            throw new UnexpectedValueException("Cached dashboard field [$key] must be an array.");
        }

        return $value;
    }

    private static function restoreNullableArray(mixed $value, string $key): ?array
    {
        if ($value === null) {
            return null;
        }

        return self::restoreArray($value, $key);
    }
}
