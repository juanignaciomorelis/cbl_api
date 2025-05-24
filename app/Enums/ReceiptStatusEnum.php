<?php

namespace App\Enums;

enum ReceiptStatusEnum: string
{
    use EnumValuesTrait;

    case Draft = 'B'; // Borrador
    case Issued = 'F'; // Facturado

    /**
     * Valida si el estado puede ser transicionado dependiendo del país.
     *
     * @param string $country Código del país (ej: "AR" para Argentina)
     * @param array $attributes Atributos adicionales a validar (ej: 'cae' => 'valor del CAE')
     * @return self
     */
    public static function validateTransition(string $country, array $attributes = []): self
    {
        return match (strtoupper($country)) {
            'AR' => self::validateArgentina($attributes),
            default => self::Draft,
        };
    }

    /**
     * Valida si se pueden realizar transiciones basadas en las reglas de Argentina.
     *
     * @param array $attributes
     * @return self
     */
    private static function validateArgentina(array $attributes): self
    {
        if (empty($attributes['CAE'])) {
            return self::Draft;
        }

        return self::Issued;
    }
}
