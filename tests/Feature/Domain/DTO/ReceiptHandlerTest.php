<?php

namespace Domain\DTO;

use App\Domain\DTO\ReceiptHandler;
use App\Models\CondicionesVenta;
use App\Models\Receipt;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Tests\TestCase;

class ReceiptHandlerTest extends TestCase
{
    private ReceiptHandler $receiptHandler;
    private const USER_ID = 12;
    private const PERSON_ID = 21;
    private const RECEIPT_TYPE = 'NDA';
    private const ASSOCIATED_RECEIPT = 'FCA 001-00000001';

    private $currencyRepository;

    private $receiptRepository;

    private $salesConditionRepository;

    private $additionalUserRepository;

    private $personRepository;

    private $inventoryRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->currencyRepository = $this->mock(CurrencyRepository::class);
        $this->receiptRepository = $this->mock(ReceiptRepository::class);
        $this->salesConditionRepository = $this->mock(CondicionesVentaRepository::class);
        $this->additionalUserRepository = $this->mock(UsuarioAdicionalRepository::class);
        $this->personRepository = $this->mock(PersonaRepository::class);
        $this->inventoryRepository = $this->mock(InventariosRepository::class);
        $this->receiptHandler = new ReceiptHandler(
            self::USER_ID,
            'US',
            $this->receiptRepository,
            $this->currencyRepository,
            $this->additionalUserRepository,
            $this->salesConditionRepository,
            $this->inventoryRepository,
            $this->personRepository
        );
    }

    public function testGetAssociatedReceiptIdWhenReceiptExists()
    {
        $expectedReceiptId = 1;

        $receipt = new Receipt();
        $receipt->IDComprobante = $expectedReceiptId;

        $this->receiptRepository->shouldReceive('findReceiptByTypes')
            ->with( self::PERSON_ID, 1, 1, ["FCA", "NCA"])
            ->once()
            ->andReturn($receipt);

        $actualReceiptId = $this->receiptHandler->getAssociatedReceiptId(
            self::PERSON_ID,
            self::RECEIPT_TYPE,
            self::ASSOCIATED_RECEIPT
        );

        $this->assertEquals($expectedReceiptId, $actualReceiptId);
    }

    public function testGetAssociatedReceiptIdWhenReceiptDoesNotExists()
    {
        $this->receiptRepository->shouldReceive('findReceiptByTypes')
            ->once()
            ->andReturn(null);

        $actualReceiptId = $this->receiptHandler->getAssociatedReceiptId(
            self::PERSON_ID,
            self::RECEIPT_TYPE,
            self::ASSOCIATED_RECEIPT
        );

        $this->assertNull($actualReceiptId);
    }

    public function testGetAssociatedReceiptIdWhenAssociatedReceiptIsNull()
    {
        $actualReceiptId = $this->receiptHandler->getAssociatedReceiptId(
            self::PERSON_ID,
            self::RECEIPT_TYPE,
            null
        );

        $this->assertNull($actualReceiptId);
    }

    public function testGetSalesConditionWhenSalesConditionIdIsNullAndSalesConditionNameIsNull()
    {
        $actualSalesCondition = $this->receiptHandler->getSalesCondition();

        $this->assertNull($actualSalesCondition);
    }

    public function testGetSalesConditionWhenSalesConditionIdExistsAndSalesConditionNameIsNull()
    {
        $salesConditionId = 1;

        $expectedSalesCondition = new CondicionesVenta();

        $this->salesConditionRepository->shouldReceive('getCondition')
            ->with($salesConditionId)
            ->once()
            ->andReturn($expectedSalesCondition);

        $actualSalesCondition = $this->receiptHandler->getSalesCondition($salesConditionId);

        $this->assertEquals($expectedSalesCondition, $actualSalesCondition);
    }

    public function testGetSalesConditionWhenSalesConditionIdIsNullAndSalesConditionNameExists()
    {
        $salesConditionName = 'Condition Name';

        $expectedSalesCondition = new CondicionesVenta();

        $this->salesConditionRepository->shouldReceive('getCondition')
            ->with(ucfirst($salesConditionName))
            ->once()
            ->andReturn($expectedSalesCondition);

        $actualSalesCondition = $this->receiptHandler->getSalesCondition(ucfirst($salesConditionName),);

        $this->assertEquals($expectedSalesCondition, $actualSalesCondition);
    }

    public function testGetCommissionWhenSellerIdAndAdditionalUserIdAreNull()
    {
        $sellerId = null;
        $additionalUserId = null;

        $actualCommission = $this->receiptHandler->getCommission($sellerId, $additionalUserId);

        $this->assertNull($actualCommission);
    }

    public function testGetCommissionWhenSellerIdExistsAndAdditionalUserIdIsNull()
    {
        $sellerId = 1;
        $additionalUserId = null;
        $expectedCommission = 10.5;

        $this->additionalUserRepository->shouldReceive('getCommission')
            ->once()
            ->andReturn($expectedCommission);

        $actualCommission = $this->receiptHandler->getCommission($sellerId, $additionalUserId);

        $this->assertEquals($expectedCommission, $actualCommission);
    }

    public function testGetCommissionWhenSellerIdIsNullAndAdditionalUserIdExists()
    {
        $country = 'US';
        $sellerId = null;
        $additionalUserId = 1;
        $expectedCommission = 20.5;

        $this->additionalUserRepository->shouldReceive('getCommission')
            ->once()
            ->andReturn($expectedCommission);

        $actualCommission = $this->receiptHandler->getCommission($sellerId, $additionalUserId);

        $this->assertEquals($expectedCommission, $actualCommission);
    }

    public function testGetCommissionWhenSellerIdAndAdditionalUserIdExist()
    {
        $country = 'US';
        $sellerId = 1;
        $additionalUserId = 2;
        $expectedCommission = 15.5;

        $this->additionalUserRepository->shouldReceive('getCommission')
            ->once()
            ->andReturn($expectedCommission);

        $actualCommission = $this->receiptHandler->getCommission($sellerId, $additionalUserId);

        $this->assertEquals($expectedCommission, $actualCommission);
    }

    public function testGetUpdatedReceiptNumber_Returns_Zero_When_No_ReceiptId_And_Type_Not_CotOrNct()
    {
        $payload = ['type' => 'FCB', 'sales_point_id' => 1];
        $result = $this->receiptHandler->getUpdatedReceiptNumber(null, null, $payload);
        $this->assertEquals('0', $result);
    }

    public function testGetUpdatedReceiptNumber_Returns_Next_Number_When_No_ReceiptId_And_Type_Is_Cot_Or_Nct()
    {
        $payload = ['type' => 'COT', 'number' => '1', 'sales_point_id' => 1];
        $number = '1';

        $this->receiptRepository->shouldReceive('getNextReceiptNumber')
            ->with('COT', 1, 1)
            ->once()
            ->andReturn($number);

        $result = $this->receiptHandler->getUpdatedReceiptNumber(1, null, $payload);
        $this->assertEquals($number, $result);
    }

    public function testGetUpdatedReceiptNumber_Returns_Payload_Number_When_ReceiptId_Is_Provided()
    {
        $payload = ['type' => 'FCB', 'number' => '1', 'sales_point_id' => 1];
        $result = $this->receiptHandler->getUpdatedReceiptNumber(1, 1, $payload);
        $this->assertEquals($payload['number'], $result);
    }

    public function testGetUpdatedMode_Returns_O_When_Cot_Or_Nct()
    {
        $result = $this->receiptHandler->getUpdatedMode('COT', 'I');
        $this->assertEquals('O', $result);

        $result = $this->receiptHandler->getUpdatedMode('NCT', 'I');
        $this->assertEquals('O', $result);
    }

    public function testGetUpdatedMode_Returns_Given_Mode_When_Not_Cot_Or_Nct()
    {
        $result = $this->receiptHandler->getUpdatedMode('FCB', 'I');
        $this->assertEquals('I', $result);
    }

    public function testGetUpdatedMode_Returns_Null_If_Given_Mode_Is_Null()
    {
        $result = $this->receiptHandler->getUpdatedMode('FCB', null);
        $this->assertNull($result);
    }

    public function testGetUpdatedExchangeRateWhenAllParametersAreNull()
    {
        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(null,null,null,null);
        $this->assertEquals(1, $actualExchangeRate);
    }

    public function testGetUpdatedExchangeRateWhenUserIdIsNotNull()
    {
        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(null,self::USER_ID,null,null);
        $this->assertEquals(1, $actualExchangeRate);
    }

    public function testGetUpdatedExchangeRateWhenExchangeRateIsNotNull()
    {
        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(null,null,1.5,null);
        $this->assertEquals(1, $actualExchangeRate);
    }

    public function testGetUpdatedExchangeRateWhenCurrencyIdIsNotNull()
    {
        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(null,null,null,1);
        $this->assertEquals(1, $actualExchangeRate);
    }

    public function testGetUpdatedExchangeRateWhenAllParametersAreNotNull()
    {
        $this->currencyRepository->shouldReceive('isActiveCurrency')
            ->with(self::USER_ID, 1)
            ->andReturn(true);

        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(1,self::USER_ID,1.5,1);
        $this->assertEquals(1.5, $actualExchangeRate);
    }

    public function testGetUpdatedExchangeRateReturnsCorrectValueWhenCurrencyIsInactive()
    {
        $expectExchangeRate = 1.5;
        $this->currencyRepository->shouldReceive('isActiveCurrency')
            ->with(self::USER_ID, 1)
            ->andReturn(false);

        $this->currencyRepository->shouldReceive('updateLastExchangeRateIfDifferent')
            ->with(self::USER_ID, 1, $expectExchangeRate)
            ->andReturn($expectExchangeRate);

        $actualExchangeRate = $this->receiptHandler->getUpdatedExchangeRate(null,self::USER_ID,$expectExchangeRate,1);
        $this->assertEquals($expectExchangeRate, $actualExchangeRate);
    }

    public function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
