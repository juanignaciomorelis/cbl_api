<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\EntryRepository;
use Tests\TestCase;

class ValidClosedPeriodTest extends TestCase
{
    protected $entryRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entryRepo = mock(EntryRepository::class);
        $this->app->instance(EntryRepository::class, $this->entryRepo);
    }

    public function testPassesMethod()
    {
        $date = '2024-03-25';
        $rule = new ValidClosedPeriod;

        // Expectation: EntryRepository's validateAccountingClosure method will be called once with specific date.
        $this->entryRepo->shouldReceive('validateAccountingClosure')
            ->once()
            ->with($date)
            ->andReturnTrue();

        // Assertion: passes method should return true.
        $this->assertTrue($rule->passes('test_date', $date));
    }

    public function testMessageMethod()
    {
        $rule = new ValidClosedPeriod();

        $this->assertSame('', $rule->message());
    }

    public function testPassesMethodReturnsFalse()
    {
        $date = '2024-03-25';
        $rule = new ValidClosedPeriod;

        // Expectation: EntryRepository's validateAccountingClosure method will be called once with specific date.
        $this->entryRepo->shouldReceive('validateAccountingClosure')
            ->once()
            ->with($date)
            ->andReturnFalse();

        // Assertion: passes method should return false.
        $this->assertFalse($rule->passes('test_date', $date));
    }
}