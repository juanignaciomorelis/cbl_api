<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Enums\DocumentTypeEnum;
use App\Repositories\Mssql\PersonaRepository;
use App\Rules\Receipt\ValidateDocument;
use Tests\TestCase;

class ValidateDocumentTest extends TestCase
{
    public function testPassesWithPersonId(): void
    {
        $validateDocument = new ValidateDocument(1, DocumentTypeEnum::DNI->value, 'CF');
        $result = $validateDocument->passes('', '');

        $this->assertTrue($result);
    }

    public function testPassesWithNonDniDocumentAndVatCondition(): void
    {
        $validateDocument = new ValidateDocument(null, DocumentTypeEnum::CUIT->value, 'RI');
        $result = $validateDocument->passes('', '');

        $this->assertTrue($result);
    }

    public function testPassesWithNonExistentDocument(): void
    {
        $mockPersonaRepository = $this->mock(PersonaRepository::class);
        $mockPersonaRepository->shouldReceive('findPersonaByDocument')->andReturn(null);
        $this->app->instance(PersonaRepository::class, $mockPersonaRepository);
        $validateDocument = new ValidateDocument(null, DocumentTypeEnum::DNI->value, 'CF');
        $result = $validateDocument->passes('', '12345678');
        $this->assertTrue($result);
    }

    public function testMessageMethod(): void
    {
        $validateDocument = new ValidateDocument(null, DocumentTypeEnum::DNI->value, 'CF');
        $message = $validateDocument->message();

        $this->assertIsString($message);
    }
}
