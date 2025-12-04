<?php

namespace App\Repositories\Mssql;

use App\Models\Seat;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Support\Facades\DB;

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

    public function getByCollectionId(int $collectionId, int $userId): ?Seat
    {
        return Seat::with('details')
            ->where('IDUsuario', $userId)
            ->where('IDCobranza', $collectionId)
            ->first();
    }

    public function createOrUpdateSeat($seat, array $payloadSeat): Seat
    {
        if (empty($seat)) {
            return Seat::create($payloadSeat);
        }

        $seat->update($payloadSeat);
        return $seat;
    }

    /**
     * Deletes subscriptions from the database based on the provided key and value.
     *
     * @param string $key The name of the column to filter by.
     * @param int $id The value to match for the specified column.
     * @return void
     */
    public function deleteSubscriptionsByKeyAndValue(string $key, int $id): void
    {
        Seat::where($key, $id)->delete();
    }

    /**
     * Deletes a seat by its unique identifier.
     *
     * @param int $id The unique identifier of the seat to be deleted.
     * @return void
     */
    public function delete(int $id): void
    {
        Seat::destroy($id);
    }
}
