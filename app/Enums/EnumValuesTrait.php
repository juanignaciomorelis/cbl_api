<?php

namespace App\Enums;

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
        return strtoupper($this->value) === strtoupper($type);
    }

    public function notEquals(string $type): bool
    {
        return strtoupper($this->value) !== strtoupper($type);
    }

    public static function exists(?string $type): bool
    {
        if (!$type) {
            return false;
        }
        return in_array(strtoupper($type), self::values());
    }

    public static function valueIn(string $value, array $enums): bool
    {
        if (empty($enums)) {
            return false;
        }

        return in_array($value, array_map(fn($enum) => $enum->value, $enums));
    }
}
