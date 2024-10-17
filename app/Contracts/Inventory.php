<?php
namespace App\Contracts;

interface Inventory {

    public function getInventaries($queryParams);

    public function getReserveInventoryId(
        int $userId,
        ?int $integrationId = null,
        bool $isFullFilment = false
    ): ?int;

}