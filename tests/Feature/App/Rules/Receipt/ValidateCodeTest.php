<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Models\Persona;
use App\Repositories\Mssql\PersonaRepository;
use Mockery\MockInterface;
use Tests\TestCase;

class ValidateCodeTest extends TestCase
{
    public function testFailsValidationWithoutPersonId()
    {
        $person = new Persona;
        $person->code = 'value';
        $this->mock(PersonaRepository::class, function ($mock) use($person) {
            $mock->shouldReceive('getByCode')
                ->with('value', 'type')
                ->andReturn($person);
        });
        $rule = new \App\Rules\Receipt\ValidateCode(null, 'type');
        $this->assertFalse($rule->passes('attribute', 'value'));
    }

    public function testPassesValidationWithPersonId()
    {
        $rule = new \App\Rules\Receipt\ValidateCode(1, 'type');

        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testValidationMessageIsString()
    {
        $rule = new \App\Rules\Receipt\ValidateCode(1, 'type');

        $this->assertIsString($rule->message());
    }

    public function testPassesValidationWithPersonIdAndInvalidCode()
    {
        $this->mock(PersonaRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('getByCode')
                ->with('value', 'type')
                ->andReturnNull();
        });
        $rule = new \App\Rules\Receipt\ValidateCode(null, 'type');
        $this->assertTrue($rule->passes('attribute', 'value'));
    }
}