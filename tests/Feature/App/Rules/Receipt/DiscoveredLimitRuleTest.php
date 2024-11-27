<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Tests\TestCase;

class DiscoveredLimitRuleTest extends TestCase
{
    public function testPassesWithTotalNotGreaterThanZero(): void
    {
        $rule = new DiscoveredLimitRule(
            receiptId: 1,
            total: 0,
            type: null
        );
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesWithEmptyReceiptId(): void
    {
        $rule = new DiscoveredLimitRule(
            receiptId: null,
            total: 10.00,
            type: null
        );
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesWithSalesConditionApplies(): void
    {
        mock(CondicionesVentaRepository::class, function ($mock) {
            $mock->shouldReceive('getCondition')->andReturn((object)['CobranzaAutomatica' => true]);
        });

        $rule = new DiscoveredLimitRule(
            receiptId: 1,
            total: 10.00,
            type: 'NCA'
        );

        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesWithCalculatedBalanceNotGreaterThanPersonLimit(): void
    {
        mock(CondicionesVentaRepository::class, function ($mock) {
            $mock->shouldReceive('getCondition')->andReturn(null);
        });
        mock(ReceiptRepository::class, function ($mock) {
            $mock->shouldReceive('calculateOutstandingReceiptBalance')->andReturn(90.00);
        });
        mock(PersonaRepository::class, function ($mock) {
            $mock->shouldReceive('getById')->andReturn((object)['LimiteDescubierto' => 100.00]);
        });

        $rule = new DiscoveredLimitRule(
            receiptId: 1,
            total: 10.00,
            type: 'NCA'
        );

        $this->assertTrue($rule->passes('attribute', 'value'));
    }
    /**
     * @test
     */
    public function testMessageShouldReturnEmptyString(): void
    {
        $rule = new DiscoveredLimitRule(
            receiptId: 1,
            total: 0,
            type: null
        );
        $this->assertEquals('', $rule->message());
    }
}
