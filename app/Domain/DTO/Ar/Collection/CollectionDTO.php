<?php

namespace App\Domain\DTO\Ar\Collection;

use App\Domain\DTO\CollectionDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Repositories\Mssql\CollectionRepository;
use App\Traits\ExchangeRateTrait;

class CollectionDTO implements CollectionDTOInterface
{
    use ExchangeRateTrait;

    const TYPE = 'RC';
    const MODO = "T";
    const IS_SENT = false;
    private ?int $collectionId;
    private ?int $personId;
    private ?string $collectionDate;
    private ?string $salePointId;
    private ?int $currencyId;
    private ?string $documentType;
    private ?string $documentNumber;
    private ?string $destinationType;
    private string $notes;
    private int $userId;
    private Receipt $receipt;
    private bool $isCreditNote;
    private Persona $person;
    private CollectionRepository $repository;
    private float $exchangeRate;
    private array $items;
    private array $paymentMethod;
    private bool $update = false;
    private float $defaultCurrencyId;

    /**
     * Constructor for the CollectionDTO
     *
     * @param Usuario $user
     * @param string $email
     * @param bool $isMultiCurrency
     * @param ?int $collectionId
     * @param array $payload
     */
    public function __construct(
        Usuario $user,
        private readonly string  $email,
        private readonly bool    $isMultiCurrency,
        ?int                     $collectionId,
        array                    $payload,
    )
    {
        $this->isCreditNote = ReceiptTypeEnum::isCreditNote($payload['receiptType'] ?? null);
        $this->userId = $user->IDUsuario;
        $this->collectionId = $collectionId;
        $this->update = $collectionId !== null;
        $this->personId = $payload['personId'] ?? $payload['IDPersona'] ?? null;
        $this->collectionDate = $payload['date'] ?? $payload['FechaCobranza'] ?? null;
        $this->salePointId = $payload['salePointId'] ?? $payload['IDPuntoVenta'] ?? null;
        $this->currencyId = $payload['currencyId'] ?? $payload['IDMoneda'] ?? null;
        $this->documentType = $payload['documentType'] ?? $payload['TipoDocumento'] ?? null;
        $this->documentNumber = $payload['documentNumber'] ?? $payload['NroDocumento'] ?? null;
        $this->destinationType = $payload['destinationType'] ?? $payload['TipoDestinatario'] ?? null;
        $this->notes = $this->isCreditNote ? 'Devolución de cobranza' : 'Cobranza generada automáticamente por ' . $payload['saleConditionName'];
        $this->repository = resolve(CollectionRepository::class);
        $collection = $this->repository->getCollectionById($this->collectionId);
        $this->exchangeRate = $this->getUpdatedExchangeRate(
            $this->collectionId,
            $user->IDUsuario,
            (float)$payload['exchangeRate'] ?? $payload['TipoDeCambio'] ?? null,
            $payload['currencyId'] ?? $payload['IDMoneda'] ?? null,
            $collection?->TipoDeCambio,
            $this->isMultiCurrency,
        );

        $this->items = $payload['collectionDetails'] ?? [];
        $this->paymentMethod = $payload['collectionPaymentMethods'] ?? [];
    }

    public function getCollectionId(): ?int
    {
        return $this->collectionId;
    }

    public function getCollectionDate(): ?string
    {
        return $this->collectionDate;
    }

    public function setCollectionDetails(array $items): void
    {
        $this->items = $items;
    }

    public function setDefaultCurrencyId(int $defaultCurrencyId): void
    {
        $this->defaultCurrencyId = $defaultCurrencyId;
    }

    public function getCollectionDetail(): array
    {
        $items = [];

        if (empty($this->items)) {
            return $this->items;
        }

        foreach ($this->items as $item) {
            $items[] = new CollectionDetailDTO($item, $this->currencyId, $this->exchangeRate, $this->update);
        }
        return $items;
    }

    /**
     * Returns the payment method for the collection.
     *
     * @return array
     */
    public function getCollectionPaymentMethod(): array
    {
        $paymentMethod = [];

        if (empty($this->paymentMethod)) {
            return $this->paymentMethod;
        }

        foreach ($this->paymentMethod as $item) {
            $paymentMethod[] = new CollectionsPaymentMethodDTO($item, $this->update);
        }

        return $paymentMethod;
    }

    /**
     * Converts the DTO into an associative array with keys in Spanish.
     *
     * @return array
     */
    public function toArray(): array
    {
        $defaultPayload = $this->getDefaultPayloadFields();
        $userAndDateFields = $this->getUserAndDateFields();

        return array_merge($defaultPayload, $userAndDateFields);
    }


    public function getTotal(): float
    {
        return collect($this->getCollectionDetail())->sum(function (CollectionDetailDTO $item) {
            return $item->getAmount();
        });
    }

    public function getTotalPaymentMethod(): float
    {
        return collect($this->getCollectionPaymentMethod())->sum(function (CollectionsPaymentMethodDTO $item) {
            return $item->getAmount();
        });
    }

    private function getDefaultPayloadFields(): array
    {
        return [
            'IDPersona' => $this->personId,
            'IDUsuario' => $this->userId,
            'Tipo' => self::TYPE,
            'FechaCobranza' => $this->collectionDate,
            'IDPuntoVenta' => $this->salePointId,
            'Numero' => (int)$this->repository->getNextCollectionNumber(self::TYPE, $this->userId),
            'Observaciones' => $this->notes,
            'IDMoneda' => $this->currencyId,
            'FechaProceso' => now(),
            'TipoDeCambio' => $this->exchangeRate,
            'Modo' => self::MODO,
            'TipoDocumento' => $this->documentType,
            'NroDocumento' => $this->documentNumber,
            'ImporteTotal' => $this->getTotal(),
            'TipoDestinatario' => $this->destinationType,
            'Enviada' => self::IS_SENT,
        ];
    }

    private function getUserAndDateFields(): array
    {
        if (!empty($this->collectionId)) {
            return [
                'UsuarioModifica' => $this->email,
            ];
        }

        return [
            'UsuarioAlta' => $this->email,
            'FechaAlta' => now(),
        ];
    }
}
