<?php

namespace App\Http\Resources;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CollectionRepository;
use Illuminate\Http\Resources\Json\JsonResource;

class CreateOrUpdateReceiptResource extends JsonResource
{

    public function __construct($resource, private readonly array $data)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        $errors = [];
        $responseArca = [];
        $collection = null;
        $allSuccess = false;
        $automaticCollection = $this->data['invoiceDTO']->getSalesCondition()->CobranzaAutomatica;
        if ($automaticCollection) {
            $collection = resolve(CollectionRepository::class)->getCollectionByReceiptId($this->IDComprobante);

            if (JWTAuth::user()->isCorporatePlan()) {
                $allSuccess = true;

                $seats = $this->data['seat'] ?? [];
                foreach ($seats as $seat) {
                    if (!$seat['success']) {
                        $allSuccess = false;
                        $errors[] = [
                            'code' => $seat['type'] === 'invoice' ? 'INVOICE_ERROR' : 'COLLECTION_ERROR',
                            'message' => $seat['message'] ?? 'Desconocido.',
                        ];
                    }
                }
            }
        }

        $emitted = $this->data['emitted'] ?? null;
        if (!empty($emitted['errors'])) {
            $errors[] = [
                'code' => 'INVOICE_ERROR',
                'message' => $emitted['errors'],
            ];
        }

        if (!empty($emitted) && empty($emitted['errors'])){
            $responseArca = [
                'observation' => $emitted['ObservacionesAFIP'] ?? null,
                'pdfUrl' => $emitted['LinkPublico'] ?? null,
            ];
        }

        $errors = [
            ...$errors,
            ...($this->data['errors'] ?? []),
        ];

        return [
            'receiptId' => $this->IDComprobante ?? null,
            'collectionId' => $collection?->IDCobranza ?? null,
            'isIssued' => !empty($emitted['CAE']),
            'message' => empty($this->IDComprobante) ? null : 'Los datos se han actualizados correctamente.',
            'seat' => $allSuccess ? 'Asientos Contables generados correctamente.' : null,
            'receiptObservation' => $this->Observaciones ?? null,
            'responseArca' => $responseArca,
            'errors' => $errors,
        ];
    }
}
