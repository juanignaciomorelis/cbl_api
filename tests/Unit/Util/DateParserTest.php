<?php

namespace Tests\Unit\Util;

use App\Utilities\DateParser;
use DateTime;
use Tests\TestCase;

class DateParserTest extends TestCase
{
    public function testParseValidDate()
    {
        $date = '2023-10-15 12:34:56';
        $expected = new DateTime('2023-10-15 12:34:56');

        $this->assertEquals($expected, DateParser::parse($date));
    }

    public function testParseInvalidDate()
    {
        $this->expectException(\InvalidArgumentException::class);
        DateParser::parse('invalid-date');
    }

    public function testGte()
    {
        $date1 = new DateTime('2023-10-15');
        $date2 = new DateTime('2023-10-14');
        $this->assertTrue(DateParser::gte($date1, $date2));
    }

    public function testGt()
    {
        $date1 = new DateTime('2023-10-15');
        $date2 = new DateTime('2023-10-14');
        $this->assertTrue(DateParser::gt($date1, $date2));
    }

    public function testLte()
    {
        $date1 = new DateTime('2023-10-14');
        $date2 = new DateTime('2023-10-15');
        $this->assertTrue(DateParser::lte($date1, $date2));
    }

    public function testLt()
    {
        $date1 = new DateTime('2023-10-14');
        $date2 = new DateTime('2023-10-15');
        $this->assertTrue(DateParser::lt($date1, $date2));
    }

    public function testSubDays()
    {
        $date = new DateTime('2023-10-15');
        $expected = new DateTime('2023-10-10');
        $this->assertEquals($expected, DateParser::subDays($date, 5));
    }
}