<?php

namespace App\Domain\DTO;

interface ReceiptDTOInterface extends BaseReceiptDTOInterface
{
    public function setMode(string $mode): void;

    public function setDateProcess(?string $dateProcess): void;
}
