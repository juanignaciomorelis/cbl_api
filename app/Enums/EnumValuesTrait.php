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

    public function equals(string|self $type): bool
    {
        if ($type instanceof self) {
            return $this->value === $type->value;
        }

        return strtoupper($this->value) === strtoupper($type);
    }

    public function notEquals(string|self $type): bool
    {
        if ($type instanceof self) {
            return $this->value !== $type->value;
        }

        return strtoupper($this->value) !== strtoupper($type);
    }

    public static function exists(string|self|null $type): bool
    {
        if ($type === null) {
            return false;
        }

        if ($type instanceof self) {
            return in_array($type->value, self::values());
        }

        return in_array(strtoupper($type), self::values());
    }
}
