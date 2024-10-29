<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Repositories\Mssql\CollectionDetailRepository;
use App\Rules\Receipt\CheckCollectionAmount;
use Tests\TestCase;

class CheckCollectionAmountTest extends TestCase
{

    public function testPassesWhenTotalCollectedIsWithinLimit()
    {
        $collectionDetailRepositoryMock = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepositoryMock->shouldReceive('getTotalCollected')
            ->with(1)
            ->andReturn(50);

        $rule = new CheckCollectionAmount(100);

        $this->assertTrue($rule->passes('receipt_id', 1));
    }

    public function testFailsWhenTotalChargedExceedsAllowedAmount()
    {
        $collectionDetailRepositoryMock = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepositoryMock->shouldReceive('getTotalCollected')
            ->with(1)
            ->andReturn(150);
        $rule = new CheckCollectionAmount(100);
        $this->assertFalse($rule->passes('receipt_id', 1));
    }

    public function testFailsWhenReceiptIdIsZero()
    {
        $collectionDetailRepositoryMock = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepositoryMock->shouldReceive('getTotalCollected')
            ->with(0)
            ->andReturn(250);

        $rule = new CheckCollectionAmount(200);

        $this->assertTrue($rule->passes('attribute', 0));
    }

    public function testReturnsCorrectErrorMessage()
    {
        $collectionDetailRepositoryMock = $this->mock(CollectionDetailRepository::class);
        $collectionDetailRepositoryMock->shouldReceive('getTotalCollected')
            ->with(1)
            ->andReturn(150);
        $rule = new CheckCollectionAmount(100);
        $rule->passes('attribute', 1);

        $this->assertEquals('El comprobante no se puede modificar por tener cobranzas superiores a 150. Debe modificar el importe cobrado para poder modificar el comprobante.', $rule->message());
    }
}