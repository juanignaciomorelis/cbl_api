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
        return $this->compareValues($type, true);
    }

    public function notEquals(string|self $type): bool
    {
        return $this->compareValues($type, false);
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

    private function compareValues(string|self $type, bool $checkEqual): bool
    {
        $isEqual = ($type instanceof self)
            ? $this->value === $type->value
            : strtoupper($this->value) === strtoupper($type);

        return $checkEqual ? $isEqual : !$isEqual;
    }
}
