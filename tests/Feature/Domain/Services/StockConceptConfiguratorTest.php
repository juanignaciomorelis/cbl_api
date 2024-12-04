<?php
namespace Domain\Services;

use App\Domain\Services\Stock\Contracts\ConceptConfiguratorInterface;
use App\Domain\Services\Stock\StockConceptConfigurator;
use App\Enums\AffectedTypeEnum;
use Tests\TestCase;

class StockConceptConfiguratorTest extends TestCase
{

    public function testInstance(): void
    {
        $this->assertInstanceOf(ConceptConfiguratorInterface::class, new StockConceptConfigurator());
    }

    public function testModificationTypeMAndEnteredValueGreaterThanZero(): void
    {
        $stockConceptConfigurator = new StockConceptConfigurator();

        $concept = $stockConceptConfigurator->configure(['modification_type' => "M", 'entered_value' => 1]);

        $this->assertSame(ConceptConfiguratorInterface::OPERATOR_ADD, $concept['origin_operator']);
        $this->assertSame(AffectedTypeEnum::STOCK, $concept['affected_stock_type']);
    }

    public function testModificationTypeMAndEnteredValueNotGreaterThanZero(): void
    {
        $stockConceptConfigurator = new StockConceptConfigurator();

        $concept = $stockConceptConfigurator->configure(['modification_type' => "M", 'entered_value' => 0]);

        $this->assertSame(ConceptConfiguratorInterface::OPERATOR_SUBTRACT, $concept['origin_operator']);
        $this->assertSame(AffectedTypeEnum::STOCK, $concept['affected_stock_type']);
    }

    public function testModificationTypeNotM(): void
    {
        $stockConceptConfigurator = new StockConceptConfigurator();

        $concept = $stockConceptConfigurator->configure(['modification_type' => "A", 'entered_value' => 1]);

        $this->assertArrayNotHasKey('origin_operator', $concept);
        $this->assertArrayNotHasKey('affected_stock_type', $concept);
    }

}