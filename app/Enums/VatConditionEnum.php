<?php

namespace App\Enums;

enum VatConditionEnum: string
{
    use EnumValuesTrait;

    case RI = 'Responsable Inscripto';
    case NI = 'Responsable NO inscripto';
    case MO = 'Monotributo';
    case EX = 'Exento';
    case NA = 'IVA No Alcanzado';
    case CF = 'Consumidor Final';

    public static function get(string $type): self
    {
        return match ($type) {
            'RI' => self::RI,
            'NI' => self::NI,
            'MO' => self::MO,
            'EX' => self::EX,
            'NA' => self::NA,
            'CF' => self::CF,
            default => null,
        };
    }

    public static function getValidReceipts(self $emitter, self $receiver): array
    {
        $rules = [
            self::RI->value => [
                self::CF->value => ['B'],
                self::MO->value => ['A'],
                self::RI->value => ['A', 'A MiPyME', 'M'],
                self::EX->value => ['B'],
            ],
            self::MO->value => [
                self::CF->value => ['C'],
                self::MO->value => ['C'],
                self::RI->value => ['C'],
                self::EX->value => ['C'],
            ],
            self::EX->value => [
                self::CF->value => ['C'],
                self::MO->value => ['C'],
                self::RI->value => ['C'],
                self::EX->value => ['C'],
            ],
        ];

        return $rules[$emitter->value][$receiver->value] ?? [];
    }
}
