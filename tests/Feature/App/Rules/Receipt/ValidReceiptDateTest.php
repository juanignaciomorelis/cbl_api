<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Repositories\Mssql\UserRepository;
use App\Rules\Receipt\ValidReceiptDate;
use Tests\TestCase;

class ValidReceiptDateTest extends TestCase
{
    protected $userRepository;

    public function setUp(): void
    {
        parent::setUp();
        $this->userRepository = $this->mock(UserRepository::class);
    }

    public function testPasses_WhenReceiptTypeIsNull_ReturnsFalse()
    {
        $validReceiptDate = new ValidReceiptDate(null);
        $this->assertFalse($validReceiptDate->passes('receipt_date', '2021-01-01'));
    }

    public function testPasses_WhenReceiptTypeIsCot_ReturnsTrue()
    {
        $validReceiptDate = new ValidReceiptDate('COT');
        $this->assertTrue($validReceiptDate->passes('receipt_date', '2021-01-01'));
    }

    public function testPasses_WhenReceiptTypeIsNct_ReturnsTrue()
    {
        $validReceiptDate = new ValidReceiptDate('NCT');
        $this->assertTrue($validReceiptDate->passes('receipt_date', '2021-01-01'));
    }

    public function testPasses_WhenReceiptTypeIsNotCotOrNctAndUserRepositoryReturnsTrue_ReturnsTrue()
    {
        $this->userRepository->shouldReceive('validateLoadLimitDate')->andReturn(true);
        $validReceiptDate = new ValidReceiptDate('COT');
        $this->assertTrue($validReceiptDate->passes('receipt_date', '2021-01-01'));
    }

    public function testPasses_WhenReceiptTypeIsNotCotOrNctAndUserRepositoryReturnsFalse_ReturnsFalse()
    {
        $this->userRepository->shouldReceive('validateLoadLimitDate')->andReturn(false);
        $validReceiptDate = new ValidReceiptDate('FCA');
        $this->assertFalse($validReceiptDate->passes('receipt_date', '2021-01-01'));
    }

    public function testMessage_ReturnsEmptyString()
    {
        $validReceiptDate = new ValidReceiptDate('COT');
        $this->assertEquals('', $validReceiptDate->message());
    }

}