<?php

namespace App\Domain\DTO\Ar;

trait EnumValuesTrait
{
    public static function values(): array
    {
        return array_map(fn($enum) => $enum->value, self::cases());
    }

    public function is(self $value): bool
    {
        return in_array($value, self::values());
    }

    public function equals(string $type): bool
    {
        return $this->value === strtoupper($type);
    }

    public function notEquals(string $type): bool
    {
        return $this->value !== strtoupper($type);
    }
}