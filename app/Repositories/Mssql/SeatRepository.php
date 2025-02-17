<?php

namespace App\Repositories\Mssql;

use App\Models\Seat;
use App\Utilities\DateParser;

class SeatRepository
{
    public static function validateAccountingClosure(int $userId, string $date): bool
    {
        $latestClosure = Seat::where('EsAsientoCierre', true)
            ->where('IDUsuario', $userId)
            ->orderBy('Fecha', 'desc')
            ->first();

        if (!empty($latestClosure)) {
            return DateParser::lte(DateParser::parse($date), DateParser::parse($latestClosure->Fecha));
        }

        return true;
    }

    public function getByReceiptId(int $receiptId, int $userId): ?Seat
    {
        return Seat::with('details')
            ->where('IDUsuario', $userId)
            ->where('IDComprobante', $receiptId)
            ->first();
    }
}