<?php

namespace App\Domain\Services\Net;

use App\Models\Receipt;
use Dompdf\Exception;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InvoiceService
{

    /**
     * Sends a request to emit a receipt using the specified receipt ID.
     *
     * @param Receipt $receipt
     * @return array The JSON response from the API request.
     */
    public static function emitReceipt(Receipt $receipt): array
    {
        if (self::isReceiptAlreadyEmitted($receipt)) {
            return [];
        }

        try {
            $apiResponse = self::fetchApiResponse($receipt->IDComprobante);
            return self::handleResponse($apiResponse, $receipt);
        } catch (\Throwable $exception) {
            return self::logErrorAndFormatResponse($exception, $receipt);
        }
    }

    private static function isReceiptAlreadyEmitted(Receipt $receipt): bool
    {
        return !empty($receipt->FechaCAE);
    }

    private static function fetchApiResponse(int $receiptId): \Illuminate\Http\Client\Response
    {
        return Http::net()->get("api/comprobantes/emitirFE?id={$receiptId}");
    }

    /**
     * @throws RequestException
     */
    private static function handleResponse(Response|PromiseInterface $apiResponse, Receipt $receipt): array
    {
        if ($apiResponse->failed()) {
            $receipt->update(['Numero' => 0]);
            return self::logErrorAndFormatResponse(new Exception('INTERNAL_CODE_ERROR', [$apiResponse->throw()]), $receipt);
        }
        return $apiResponse->json();
    }

    private static function logErrorAndFormatResponse(\Throwable $exception, Receipt $receipt): array
    {
        $receipt->update(['Numero' => 0]);
        Log::error("Error al intentar emitir la FE: " . $exception->getMessage(), [
            'receiptId' => $receipt->IDComprobante,
            'error' => $exception
        ]);
        return ['error' => 'Error al intentar emitir la FE: ' . $exception->getMessage()];
    }

}
