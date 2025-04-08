<?php
namespace App\Enums;

enum MoveType : string{

    use EnumValuesTrait;
    case ACT = "ActualizacionCosto";

    case Purchase = 'Compra';
    case Receipt = 'Comprobante';
    case ChangeDeposit = 'CambioDeposito';
    case StockModification = 'ModificacionStock';
    case Booking = 'Reserva';
    case StockCancellation = 'AnulacionStock';
    case BulkUpdate = 'ActualizacionMasiva';
}