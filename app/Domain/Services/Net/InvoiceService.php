<?php

namespace App\Domain\Services\Net;

use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InvoiceService
{

    public function __construct(private readonly ReceiptRepository $receiptRepository)
    {
    }

    /**
     * Sends a request to emit a receipt using the specified receipt ID.
     *
     * @param Receipt $receipt
     * @return array The JSON response from the API request.
     */
    public function emitReceipt(Receipt $receipt): array
    {
        if (self::isReceiptAlreadyEmitted($receipt)) {
            return [];
        }

        try {
            $apiResponse = Http::net()->get("api/comprobantes/emitirFE?id={$receipt->IDComprobante}");
            return $this->handleResponse($apiResponse, $receipt);
        } catch (\Throwable $exception) {
            return $this->logErrorAndFormatResponse($exception, $receipt);
        }
    }

    public function delete(int $id): void
    {
        Http::net()->delete("api/comprobantes/{$id}");
    }

    /**
     * Downloads a PDF for the specified receipt ID.
     *
     * @param int $receiptId
     * @return string|null The PDF content as a string if the request is successful, or null otherwise.
     */
    public function downloadPdf(int $receiptId): ?string
    {
        $apiResponse = Http::net()->get("api/comprobantes/obtenerPdf?id={$receiptId}");

        if ($apiResponse->successful()) {
            return $apiResponse->body();
        }

        return null;
    }

    private static function isReceiptAlreadyEmitted(Receipt $receipt): bool
    {
        return !empty($receipt->FechaCAE);
    }

    /**
     * @throws RequestException
     */
    private function handleResponse(Response|PromiseInterface $apiResponse, Receipt $receipt): array
    {
        if ($apiResponse->failed()) {

            $lockedReceipt = $this->receiptRepository->getLockedReceipt($receipt->IDComprobante);
            if (!$lockedReceipt) {
                return ['errors' => 'Receipt not found'];
            }

            $lockedReceipt->update(['Numero' => 0]);
            return ['errors' => $apiResponse->json('Description')];
        }

        $responseJson = $apiResponse->json();

        $receipt->update(['ObservacionesAfip' => $responseJson['ObservacionesAFIP'] ?? null]);

        return $responseJson;
    }

    private function logErrorAndFormatResponse(\Throwable $exception, Receipt $receipt): array
    {
        $lockedReceipt = $this->receiptRepository->getLockedReceipt($receipt->IDComprobante);
        if (!$lockedReceipt) {
            return ['errors' => 'Receipt not found'];
        }

        $lockedReceipt->update(['Numero' => 0]);
        Log::error("Error al intentar emitir la FE: " . $exception->getMessage(), [
            'receiptId' => $lockedReceipt->IDComprobante,
            'error' => $exception
        ]);
        return ['error' => 'Error al intentar emitir la FE: ' . $exception->getMessage()];
    }
}
