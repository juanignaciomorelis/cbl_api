<?php

namespace App\Enums;

enum ReceiptTypeEnum: string
{
    use EnumValuesTrait;

    case FCA = 'FCA';
    case NCA = 'NCA';
    case FCB = 'FCB';
    case NCB = 'NCB';
    case FCC = 'FCC';
    case NCC = 'NCC';
    case FCE = 'FCE';
    case NCE = 'NCE';
    case FCM = 'FCM';
    case NCM = 'NCM';
    case COT = 'COT';
    case NCT = 'NCT';
    case NDA = 'NDA';
    case NDB = 'NDB';
    case NDC = 'NDC';
    case NDE = 'NDE';
    case NDM = 'NDM';
    case RCA = 'RCA';
    case RCB = 'RCB';
    case RCC = 'RCC';
    case SIN = 'SIN';
    case PRE = 'PRE';

    public static function typeOfExport(): array
    {
        return [
            self::FCE,
            self::NCE,
            self::NDE,
        ];
    }

    public static function exists(string $type): bool
    {
        return in_array(strtoupper($type), self::values());
    }

    public static function isCotOrNct(?string $type): bool
    {
        if (!$type) {
            return false;
        }
        try {
            $enumType = self::from(strtoupper($type));
        } catch (\ValueError $e) {
            return false;
        }

        return in_array($enumType, [self::COT, self::NCT], true);
    }

    public static function getRelatedReceiptTypes(string $type): array
    {
        return match (self::from(strtoupper($type))) {
            self::NCA => [self::FCA->value, self::NDA->value],
            self::NCB => [self::FCB->value, self::NDB->value],
            self::NCC => [self::FCC->value, self::NDC->value],
            self::NCE => [self::FCE->value, self::NDE->value],
            self::NCM => [self::FCM->value, self::NDM->value],
            self::NDA => [self::FCA->value, self::NCA->value],
            self::NDB => [self::FCB->value, self::NCB->value],
            self::NDC => [self::FCC->value, self::NCC->value],
            self::NDE => [self::FCE->value, self::NCE->value],
            self::NDM => [self::FCM->value, self::NCM->value],
            default => ['', ''],
        };
    }

    public static function isCreditNote(?string $type): bool
    {
        return $type && str_starts_with(strtoupper($type), 'NC');
    }

    public static function isDebitNote(?string $type): bool
    {
        return $type && str_starts_with(strtoupper($type), 'ND');
    }
}
