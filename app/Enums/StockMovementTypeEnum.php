<?php

namespace App\Enums;

use App\Domain\DTO\Ar\EnumValuesTrait;

enum StockMovementTypeEnum: string
{
    use EnumValuesTrait;

    case Compra = 'Compra Stock';
    case Comprobante = 'Venta Stock';
    case CambioDeposito = 'Transferencia Stock';
    case ModificacionStock = 'Modificacion Stock';
    case Reserva = 'Reserva Stock';
    case ActualizacionCosto = 'Actualizacion Costo';
    case AnulacionStock = 'Anulacion Stock';
    case ActualizacionMasiva = 'Actualizacion Masiva Stock';
}
