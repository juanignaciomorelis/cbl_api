<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionDetailRepository;
use Tests\TestCase;

class CreditNoteRuleTest extends TestCase
{
    public function testPassesReturnFalse(): void
    {
        $receiptId = 1;
        $value = 'NC123';
        $collectionDetailRepository = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepository->shouldReceive('hasAssociatedCharges')->with($receiptId)->andReturn(true);
        $creditNoteRule = new CreditNoteRule($receiptId);
        $this->assertFalse($creditNoteRule->passes('attribute', $value));
    }

    public function testPassesReturnTrueWhenReceiptIdIsZero(): void
    {
        $receiptId = 0;
        $value = 'NC123';
        $this->mock(CollectionDetailRepository::class);
        $creditNoteRule = new CreditNoteRule($receiptId);
        $this->assertTrue($creditNoteRule->passes('attribute', $value));
    }

    public function testPassesReturnTrue(): void
    {
        $receiptId = 1;
        $value = 'NC123';
        $collectionDetailRepository = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepository->shouldReceive('hasAssociatedCharges')->with($receiptId)->andReturn(false);
        $creditNoteRule = new CreditNoteRule($receiptId);
        $this->assertTrue($creditNoteRule->passes('attribute', $value));
    }
}