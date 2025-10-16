<?php

namespace App\Enums;

use App\Exceptions\ContabiliumException;
use ValueError;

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
    case VOI = 'VOI';
    case NCV = 'NCV';

    public static function isTypeOfExport(?string $type): bool
    {
        if (!$type) {
            return false;
        }

        return !in_array(self::from(strtoupper($type)), [self::FCE, self::NCE]) || self::NDE->equals($type);
    }

    public static function isCotOrNct(?string $type): bool
    {
        if (!$type) {
            return false;
        }
        try {
            $enumType = self::from(strtoupper($type));
        } catch (ValueError $e) {
            return false;
        }

        return in_array($enumType, [self::COT, self::NCT], true);
    }

    public static function isVoiOrNcv(?string $type): bool
    {
        if (!$type) {
            return false;
        }
        try {
            $enumType = self::from(strtoupper($type));
        } catch (ValueError $e) {
            return false;
        }

        return in_array($enumType, [self::VOI, self::NCV], true);
    }

    public static function isFiscal(?string $type): bool
    {
        if (!$type) {
            return false;
        }

        return in_array(
            self::from(strtoupper($type)),
            [self::COT, self::VOI, self::NCT, self::NCV,],
            true
        );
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
            self::NCT => [self::COT->value, self::NCT->value],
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

    /**
     * @throws ContabiliumException
     */
    public static function getCreditNoteTypeForSaleInvoice(string $type, bool $abbreviated = false, bool $isMiPyME = false): string
    {
        if ($abbreviated) {
            return match (self::from(strtoupper($type))) {
                self::FCA => self::NCA->value,
                self::FCB => self::NCB->value,
                self::FCC => self::NCC->value,
                self::FCE => self::NCE->value,
                self::FCM => self::NCM->value,
                self::COT => self::NCT->value,
                default => throw new ContabiliumException('INVALID_RECEIPT_TYPE'),
            };
        }

        return match (self::from(strtoupper($type))) {
            self::FCA => $isMiPyME ? "Nota crédito eletrónica A" : "Nota crédito A",
            self::FCB => $isMiPyME ? "Nota crédito eletrónica B" : "Nota crédito B",
            self::FCC => $isMiPyME ? "Nota crédito eletrónica C" : "Nota crédito C",
            self::FCE => "Nota crédito por operaciones con el Exterior",
            self::FCM => "Nota crédito M",
            self::COT => "Nota crédito cot",
            default => throw new ContabiliumException('INVALID_RECEIPT_TYPE'),
        };
    }
}
