<?php

namespace App\Rules\Receipt;

use App\Models\Concept;
use App\Models\StockConcept;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\StockConceptRepository;
use Mockery;
use Tests\TestCase;

class ValidInventoryTest extends TestCase
{
    /**
     * @test
     */
    public function it_passes_when_it_is_passing_case()
    {
        $validInventory = new ValidInventory(null, null, [], 'online', null);
        $this->assertTrue($validInventory->passes('attribute', 'value'));
    }

    /**
     * @test
     */
    public function it_passes_when_concept_is_valid()
    {
        $concept = new Concept();
        $concept->id = 1;
        $concept->stock = 10;
        $concept->stockMin = 5;
        $concept->stockMax = 15;

        $conceptsRepository = Mockery::mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $validInventory = new ValidInventory(null, null, [['concept_id' => 1, 'quantity' => 5]], 'online', null, $conceptsRepository);
        $this->assertTrue($validInventory->passes('attribute', 'value'));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'P';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => 20,
                'code' => 'ABC-123',
                'concept_type' => 'T',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertFalse($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => 20,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_zero()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => 0,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_negative()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => -1,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_null()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => null,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_empty()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => '',
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_string()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => 'string',
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_array()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => [],
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_object()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => new \stdClass(),
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_boolean()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => true,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    /**
     * @test
     */
    public function it_fails_when_concept_is_invalid_and_type_is_service_and_quantity_is_float()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'S';
        $concept->Codigo = 'ABC-123';

        $items = [
            [
                'concept_id' => 1,
                'quantity' => 1.5,
                'code' => 'ABC-123',
                'concept_type' => 'S',
            ]
        ];

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        $validInventory = new ValidInventory(null, null, $items, 'online', 'FCA');
        $this->assertTrue($validInventory->passes('attribute', 1));
    }

    public function testValidInventoryWithSufficientStock()
    {
        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn(new Concept(['IDConcepto' => 1, 'Tipo' => 'P', 'Codigo' => 'PROD1']));

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept([
                'Stock' => 5,
                'Reserva' => 5,
            ]));

        // Items data
        $items = [['concept_id' => 1, 'quantity' => 5, 'concept_type' => 'P', 'code' => "PROD1"]];

        // Create instance of the rule
        $rule = new ValidInventory(null, null, $items, null, null);

        // Assert that the rule passes
        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testInvalidInventoryWithInsufficientStock()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'P';
        $concept->Codigo = 'PROD1';
        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept(['Stock' => 0, 'Reserva' => 2]));

        // Items data
        $items = [['concept_id' => 1, 'quantity' => 5, 'concept_type' => 'P', 'code' => 'ABC-123']];

        $rule = new ValidInventory(null, null, $items, 'web', null);

        $this->assertFalse($rule->passes('attribute', 1));
        $this->assertEquals(
            'El producto PROD1 no tiene stock suficiente en el inventario seleccionado.',
            $rule->message()
        );
    }

    public function testValidInventoryWithChannelIsNull()
    {
        $rule = new ValidInventory(null, null, [], null, null);
        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testValidInventoryWithChannelIsPosoffline()
    {
        $rule = new ValidInventory(null, null, [], 'posoffline', null);
        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testValidInventoryWithCreditNote()
    {
        $rule = new ValidInventory(null, null, [], null, 'NCA');
        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testInvalidInventoryWithMultipleProductsInsufficientStock()
    {
        $concept = new Concept();
        $concept->IDConcepto = 1;
        $concept->Tipo = 'P';
        $concept->Codigo = 'PROD1';

        $concept2 = new Concept();
        $concept2->IDConcepto = 2;
        $concept2->Tipo = 'P';
        $concept2->Codigo = 'PROD2';

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $conceptsRepository->shouldReceive('getConceptById')
            ->with(2)
            ->andReturn($concept2);

        $stockConceptRepository = $this->mock(StockConceptRepository::class);
        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 1)
            ->andReturn(new StockConcept(['Stock' => 0, 'Reserva' => 2]),);

        $stockConceptRepository->shouldReceive('getStock')
            ->with(1, 2)
            ->andReturn(new StockConcept(['Stock' => 1, 'Reserva' => 2]),);

        // Items data
        $items = [
            ['concept_id' => 1, 'quantity' => 5, 'concept_type' => 'P', 'code' => "PROD1"],
            ['concept_id' => 2, 'quantity' => 5, 'concept_type' => 'P', 'code' => "PROD2"],
        ];

        $rule = new ValidInventory(null, null, $items, 'web', null);

        $this->assertFalse($rule->passes('attribute', 1));
        $this->assertEquals(
            'Los productos PROD1, PROD2 no tienen stock suficiente en el inventario seleccionado.',
            $rule->message()
        );
    }

    public function testInvalidInventoryWithComboProductInsufficientStock()
    {
        $concept = $this->mock(Concept::class, function ($mock) {

            $mock->shouldReceive('getAttribute')
                ->with('IDConcepto')
                ->andReturn(1);

            $mock->shouldReceive('getAttribute')
                ->with('Tipo')
                ->andReturn('S');

            $mock->shouldReceive('getAttribute')
                ->with('Codigo')
                ->andReturn('PROD1');

            $comboMock = Mockery::mock('Illuminate\Database\Eloquent\Relations\HasMany');

            $comboMock->shouldReceive('whereHas')
                ->with('concept', Mockery::on(function ($closure) {
                    $queryMock = Mockery::mock('Illuminate\Database\Eloquent\Builder');
                    $queryMock->shouldReceive('where')
                        ->with('Tipo', 'P')
                        ->andReturnSelf();

                    $closure($queryMock);

                    return true;
                }))
                ->andReturnSelf();

            $comboMock->shouldReceive('get')->andReturn(collect([
                (object) [
                    'IDConceptoItem' => 2,
                    'Cantidad' => 2,
                    'item' => (object) ['codigo' => 'ABC123']
                ],
                (object) [
                    'IDConceptoItem' => 3,
                    'Cantidad' => 1,
                    'item' => (object) ['codigo' => 'XYZ456']
                ]
            ]));

            $mock->shouldReceive('combo')->andReturn($comboMock);
        });

        $conceptsRepository = $this->mock(ConceptsRepository::class);
        $conceptsRepository->shouldReceive('getConceptById')
            ->with(1)
            ->andReturn($concept);

        $items = [
            ['concept_id' => 1, 'quantity' => 5, 'concept_type' => 'P', 'code' => "PROD1"],
        ];

        $rule = new ValidInventory(null, null, $items, 'web', null);

        $this->assertFalse($rule->passes('attribute', 1));
        $this->assertEquals(
            'Los productos ABC123, XYZ456 no tienen stock suficiente en el inventario seleccionado.',
            $rule->message()
        );
    }
}