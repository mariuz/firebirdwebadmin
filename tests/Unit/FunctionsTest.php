<?php

use PHPUnit\Framework\TestCase;

class FunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        // build_title and charset helpers depend on these globals
        $GLOBALS['s_connected'] = false;
        $GLOBALS['s_login'] = ['database' => 'test.fdb', 'charset' => 'NONE', 'dialect' => 3];
        $GLOBALS['charset'] = 'UTF-8';
    }

    public function testBuildTitleDisconnected()
    {
        $GLOBALS['s_connected'] = false;
        $title = build_title('Database');
        $this->assertEquals('Firebird Web Admin / Database', $title);
    }

    public function testBuildTitleConnected()
    {
        $GLOBALS['s_connected'] = true;
        $title = build_title('Database');
        $this->assertEquals('Firebird Web Admin / Database: test.fdb', $title);
    }

    public function testSplitSqlStatementsIssue22SetTermTrigger()
    {
        $script = <<<'SQL'
SET TERM ^ ;
CREATE OR ALTER trigger XXX_YYY0 for AAAAAAAA
active before delete position 0
AS
begin
  --something
end;^
SET TERM ; ^
SQL;

        $statements = split_sql_statements($script);
        $this->assertCount(1, $statements);
        $this->assertStringStartsWith('CREATE OR ALTER trigger XXX_YYY0', $statements[0]);
        $this->assertStringEndsWith('end;', $statements[0]);
        $this->assertStringNotContainsString('^', $statements[0]);
    }

    public function testSplitSqlStatementsIssue21SetTermExecuteBlock()
    {
        $script = <<<'SQL'
SET TERM !! ;
EXECUTE BLOCK AS
BEGIN
--something
END!!
SET TERM ; !!
SQL;

        $statements = split_sql_statements($script);
        $this->assertCount(1, $statements);
        $this->assertStringStartsWith('EXECUTE BLOCK AS', $statements[0]);
        $this->assertStringEndsWith('END', $statements[0]);
        $this->assertStringNotContainsString('!!', $statements[0]);
    }

    public function testSplitSqlStatementsRespectsQuotesAndComments()
    {
        $script = <<<'SQL'
-- leading comment
SELECT 'a;b''c' FROM RDB$DATABASE;
/* block ; comment */
SELECT "col;name" FROM RDB$DATABASE;
SQL;

        $statements = split_sql_statements($script);
        $this->assertCount(2, $statements);
        $this->assertStringContainsString("'a;b''c'", $statements[0]);
        $this->assertStringContainsString('"col;name"', $statements[1]);
    }

    public function testSplitSqlStatementsLeadingCommentBeforeSetTerm()
    {
        $script = <<<'SQL'
-- header comment
SET TERM ^;
EXECUTE BLOCK AS BEGIN END^
SET TERM ;^
SELECT 1 FROM RDB$DATABASE;
SQL;

        $statements = split_sql_statements($script);
        $this->assertCount(2, $statements);
        $this->assertEquals('EXECUTE BLOCK AS BEGIN END', $statements[0]);
        $this->assertEquals('SELECT 1 FROM RDB$DATABASE', $statements[1]);
    }

    public function testIsTextBlobContent()
    {
        $this->assertTrue(is_text_blob_content(''));
        $this->assertTrue(is_text_blob_content("SELECT * FROM MON\$STATEMENTS;\n"));
        $this->assertTrue(is_text_blob_content("GOIÁS VELHO\t\r\n"));
        $this->assertFalse(is_text_blob_content("\x89PNG\r\n\x1a\n\x00\x00"));
        $this->assertFalse(is_text_blob_content("abc\x00def"));
        $this->assertFalse(is_text_blob_content("abc\x07def"));
    }

    public function testCharsetConversionWin1252ToUtf8Issue11()
    {
        // "GOIÁS VELHO" encoded in WIN1252 (0xC1 = Á)
        $win1252 = "GOI\xC1S VELHO";
        $this->assertEquals('GOIÁS VELHO', fb_to_html_charset($win1252, 'WIN1252'));
        $this->assertEquals('GOIÁS VELHO', fb_to_html_charset($win1252, 'ISO8859_1'));
        // NONE fallback rescues legacy WIN1252 bytes while preserving valid UTF-8
        $this->assertEquals('GOIÁS VELHO', fb_to_html_charset($win1252, 'NONE'));
        $this->assertEquals('GOIÁS VELHO', fb_to_html_charset('GOIÁS VELHO', 'NONE'));
        $this->assertEquals('GOIÁS VELHO', fb_to_html_charset('GOIÁS VELHO', 'UTF8'));
        // Round-trip UTF-8 back to WIN1252
        $this->assertEquals($win1252, html_to_fb_charset('GOIÁS VELHO', 'WIN1252'));
        // OCTETS is untouched
        $this->assertEquals($win1252, fb_to_html_charset($win1252, 'OCTETS'));
    }

    public function testFbEscapeHtmlEscapesAndConvertsCharset()
    {
        $win1252 = "<b>GOI\xC1S & \"VELHO\"</b>";
        $this->assertEquals(
            '&lt;b&gt;GOIÁS &amp; &quot;VELHO&quot;&lt;/b&gt;',
            fb_escape_html($win1252, 'WIN1252')
        );
    }

    public function testHaveActiveTrigger()
    {
        $triggers = [
            'TRG_A' => ['table' => 'USERS', 'status' => 'Active', 'phase' => 'before', 'type' => ['insert']],
            'TRG_B' => ['table' => 'USERS', 'status' => 'Inactive', 'phase' => 'after', 'type' => ['delete']],
        ];

        $this->assertTrue(have_active_trigger($triggers, 'USERS', 'before', 'insert'));
        $this->assertFalse(have_active_trigger($triggers, 'USERS', 'before', 'update'));
        $this->assertFalse(have_active_trigger($triggers, 'USERS', 'after', 'delete'));
        $this->assertFalse(have_active_trigger($triggers, 'OTHER', 'before', 'insert'));
    }
}
