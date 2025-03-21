<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Rules\Receipt\ValidateAssociatedReceiptFormat;
use Tests\TestCase;

class ValidateAssociatedReceiptFormatTest extends TestCase
{
    private const ATTRIBUTE = 'attribute';
    private const GOOD_VALUE = '0001-00000001';
    private const BAD_VALUE = '!12-345ABC';

    public function testPassesWithGoodValue(): void
    {
        $validateAssociatedReceiptFormat = new ValidateAssociatedReceiptFormat([
            'type' => 'FCA',
        ]);
        $result = $validateAssociatedReceiptFormat->passes(self::ATTRIBUTE, self::GOOD_VALUE);
        $this->assertTrue($result);
    }

    public function testPassesWithGoodValue1(): void
    {
        $validateAssociatedReceiptFormat = new ValidateAssociatedReceiptFormat([
            'type' => 'FCA',
        ]);
        $result = $validateAssociatedReceiptFormat->passes(self::ATTRIBUTE, 'FCA '.self::GOOD_VALUE);
        $this->assertTrue($result);
    }

    public function testPassesWithBadValue(): void
    {
        $validateAssociatedReceiptFormat = new ValidateAssociatedReceiptFormat([
            'type' => 'FCA',
        ]);
        $result = $validateAssociatedReceiptFormat->passes(self::ATTRIBUTE, self::BAD_VALUE);
        $this->assertFalse($result);
    }
}