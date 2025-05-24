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

    public function executeFIFOorLIFOQuery(string $procedureName, $item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        DB::statement("CREATE TABLE ##TempResult (Precio DECIMAL(18, 2));");

        $sql = "
        INSERT INTO ##TempResult
        EXEC {$procedureName}
            @IDConcepto = :conceptId,
            @fechaHasta = :dateCreated,
            @cantAVender = :quantity,
            @metodoOrdenamiento = :inventoryValuationMethod,
            @IDUsuario = :userId
    ";

        DB::statement($sql, [
            'conceptId' => $item->IDConcepto,
            'dateCreated' => $dateCreated,
            'quantity' => (int) $item->Cantidad,
            'inventoryValuationMethod' => $inventoryValuationMethod,
            'userId' => $userId,
        ]);

        $result = DB::select("SELECT Precio FROM ##TempResult");
        DB::statement("DROP TABLE ##TempResult");

        return $result[0]->Precio ?? 0.0;
    }

    public function getWeightedPrice(string $procedureName, int $conceptId, DateTime $date): float
    {
        $sql = "SELECT {$procedureName}(:conceptId, :createdAt)";
        $result = DB::select($sql, [
            'conceptId' => $conceptId,
            'createdAt' => $date->format('Y-m-d H:i:s'),
        ]);

        return !empty($result[0]) && property_exists($result[0], '')
            ? (float) $result[0]->{''}
            : 0.0;
    }
}