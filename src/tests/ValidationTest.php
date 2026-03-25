<?php

use PHPUnit\Framework\TestCase;
use config\Validation;
// Channel types are plain strings now

final class ValidationTest extends TestCase
{
    public function testValTypeAcceptsCleanString(): void
    {
        $this->assertTrue(Validation::valType('Hello World', 'string'));
    }

    // public function testValTypeRejectsStringWithHtml(): void
    // {
    //     $this->assertFalse(Validation::valType('<b>X</b>', 'string'));
    // }

    public function testValTypeValidatesEmail(): void
    {
        $this->assertTrue(Validation::valType('user@example.com', 'email'));
        $this->assertFalse(Validation::valType('invalid-email', 'email'));
    }

    public function testValTypeValidatesIntegers(): void
    {
        $this->assertTrue(Validation::valType('10', 'int'));
        $this->assertFalse(Validation::valType('10.5', 'int'));
    }

    public function testValTypeValidatesFloats(): void
    {
        $this->assertTrue(Validation::valType('3.14', 'float'));
        $this->assertFalse(Validation::valType('abc', 'float'));
    }

    // public function testValTypeValidatesChannelTypeEnum(): void
    // {
    //     $this->assertTrue(Validation::valType('DIMMER', 'ChannelType'));
    //     $this->assertFalse(Validation::valType('UNKNOWN', 'ChannelType'));
    // }

    public function testValTypeReturnsFalseForUnknownType(): void
    {
        $this->assertFalse(Validation::valType('anything', 'unknown_type'));
    }
}
