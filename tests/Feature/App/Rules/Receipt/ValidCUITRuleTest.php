<?php

namespace Tests\Feature\App\Rules\Receipt;
use App\Enums\DocumentTypeEnum;
use App\Models\Persona;
use App\Repositories\Mssql\PersonaRepository;
use App\Rules\Receipt\ValidCUITRule;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ValidCUITRuleTest extends TestCase
{
    public function testPassesWithNonEmptyPersonId()
    {
        $rule = new ValidCUITRule(1, DocumentTypeEnum::DNI->value);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesWithNullPersonId()
    {
        $rule = new ValidCUITRule(null, DocumentTypeEnum::DNI->value);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesWithCuitAndEmptyPersonNoRecord()
    {
        $value = 'SampleCUIT';
        $repository = $this->mock(PersonaRepository::class);

        $repository->shouldReceive('findPersonaByDocument')->andReturn(new Persona());

        $rule = new ValidCUITRule(null, DocumentTypeEnum::CUIT->value);
        $this->app->instance(PersonaRepository::class, $repository);
        DB::shouldReceive('table->where->exists')->andReturn(false);

        $this->assertFalse($rule->passes('attribute', $value));
    }
}