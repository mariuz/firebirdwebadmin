<?php

use PHPUnit\Framework\TestCase;

class FirebirdTest extends TestCase
{
    public function testGetPresetCharsets()
    {
        $charsets = get_preset_charsets();
        $this->assertIsArray($charsets);
        $this->assertContains('UTF8', $charsets);
        $this->assertContains('NONE', $charsets);
        $this->assertContains('WIN1252', $charsets);
    }

    public function testGetDatatypes()
    {
        $datatypes = get_datatypes();
        $this->assertIsArray($datatypes);
        $this->assertArrayHasKey(37, $datatypes); // VARCHAR
        $this->assertEquals('VARCHAR', $datatypes[37]);
        // Firebird 3/4/5 datatypes
        $this->assertEquals('BOOLEAN', $datatypes[23]);
        $this->assertEquals('DECFLOAT(16)', $datatypes[24]);
        $this->assertEquals('DECFLOAT(34)', $datatypes[25]);
        $this->assertEquals('INT128', $datatypes[26]);
        $this->assertEquals('TIME WITH TIME ZONE', $datatypes[28]);
        $this->assertEquals('TIMESTAMP WITH TIME ZONE', $datatypes[29]);
    }

    public function testFirebirdCharsetToPhpEncoding()
    {
        $this->assertEquals('Windows-1252', firebird_charset_to_php_encoding('WIN1252'));
        $this->assertEquals('ISO-8859-1', firebird_charset_to_php_encoding('ISO8859_1'));
        $this->assertEquals('UTF-8', firebird_charset_to_php_encoding('UTF8'));
        $this->assertEquals('Windows-1251', firebird_charset_to_php_encoding('WIN1251'));
        $this->assertNull(firebird_charset_to_php_encoding('NONE'));
        $this->assertNull(firebird_charset_to_php_encoding('OCTETS'));
    }
}
