<?php

use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['s_login'] = ['database' => 'test.fdb', 'host' => 'localhost', 'dialect' => 3, 'charset' => 'UTF8'];
        $GLOBALS['s_tables'] = [
            'USERS' => ['is_view' => false],
            'ITEMS' => ['is_view' => false],
        ];
        $GLOBALS['s_fields'] = [
            'USERS' => [
                ['name' => 'ID', 'type' => 'INTEGER'],
                ['name' => 'NAME', 'type' => 'VARCHAR'],
            ],
            'ITEMS' => [
                ['name' => 'ID', 'type' => 'INTEGER'],
                ['name' => 'TITLE', 'type' => 'VARCHAR'],
                ['name' => 'USER_ID', 'type' => 'INTEGER'],
            ],
        ];
        $_SESSION = [];
    }

    public function testDebugFilesDisabledByDefault()
    {
        $this->assertFalse(DEBUG_FILES);
    }

    public function testBuildSqlFileCreatesPrivateFile()
    {
        $path = build_sql_file("SELECT 1 FROM RDB\$DATABASE;");
        try {
            $this->assertFileExists($path);
            $this->assertEquals("SELECT 1 FROM RDB\$DATABASE;\n", file_get_contents($path));
            if (DIRECTORY_SEPARATOR === '/') {
                $perms = fileperms($path) & 0777;
                $this->assertEquals(0600, $perms);
            }
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testBuildIsqlExecSpecPassesCredentialsViaEnvNotCli()
    {
        list($args, $env) = build_isql_exec_spec(['-m', '-x', 'localhost:test.fdb'], 'SYSDBA', 's3cr3t$(id)');
        $this->assertEquals(['-m', '-x', 'localhost:test.fdb'], $args);
        $this->assertNotContains('-p', $args);
        $this->assertNotContains('s3cr3t$(id)', $args);
        $this->assertEquals('SYSDBA', $env['ISC_USER']);
        $this->assertEquals('s3cr3t$(id)', $env['ISC_PASSWORD']);
    }

    public function testExecCommandRejectsUnsafeBinaryNamesAndStringArgs()
    {
        list($out, $err) = exec_command('../bin/sh', ['-c', 'id']);
        $this->assertSame([], $out);
        $this->assertNotEmpty($err);

        list($out2, $err2) = exec_command('isql-fb;id', []);
        $this->assertSame([], $out2);
        $this->assertNotEmpty($err2);

        list($out3, $err3) = exec_command('isql-fb', ' -m -x db');
        $this->assertSame([], $out3);
        $this->assertNotEmpty($err3);
    }

    public function testIbwaEscapeshellargUsesNativeEscaping()
    {
        $payload = '$(id)`whoami`"test"';
        $this->assertEquals(escapeshellarg($payload), ibwa_escapeshellarg($payload));
        $this->assertEquals('', ibwa_escapeshellarg(''));
        $this->assertEquals('', ibwa_escapeshellarg(null));
    }

    public function testSanitizeLanguageNameAllowlistBlocksTraversal()
    {
        $this->assertEquals('english', sanitize_language_name('English'));
        $this->assertEquals('Czech', sanitize_language_name('czech'));
        $this->assertEquals('Portuguese, Brazilian', sanitize_language_name('Portuguese, Brazilian'));
        $this->assertEquals('german', sanitize_language_name('German'));

        // Path traversal and arbitrary inputs fall back to LANGUAGE
        $this->assertEquals(LANGUAGE, sanitize_language_name('../../etc/passwd'));
        $this->assertEquals(LANGUAGE, sanitize_language_name('../inc/configuration'));
        $this->assertEquals(LANGUAGE, sanitize_language_name("english\0.txt"));
        $this->assertEquals(LANGUAGE, sanitize_language_name('nonexistent'));
        $this->assertEquals(LANGUAGE, sanitize_language_name(''));
    }

    public function testGetLanguageFileBlocksSessionAndArgTraversal()
    {
        $_SESSION['s_cust']['language'] = '../inc/configuration';
        $file = get_language_file('./lang');
        $this->assertEquals('./lang' . DIRECTORY_SEPARATOR . 'english.inc.php', $file);

        $file2 = get_language_file('./lang', '../../inc/debug_funcs');
        $this->assertEquals('./lang' . DIRECTORY_SEPARATOR . 'english.inc.php', $file2);

        $file3 = get_language_file('./lang', 'Czech');
        $this->assertEquals('./lang' . DIRECTORY_SEPARATOR . 'Czech.inc.php', $file3);
    }

    public function testSetCustomizeSettingsSanitizesCookieFields()
    {
        // Forged cookie with LFI language and SQLi in watchtable fields
        $cookie = implode("\n", [
            get_customize_cookie_version(),
            '#FFFFFF',
            '../inc/configuration',
            '',
            '80|6',
            '',
            '1',
            '1|1|0',
            'ITEMS|USER_ID|NAME',
            'test.fdb|ITEMS|1;DROP TABLE X|ID|DESC;DROP',
        ]);

        $settings = set_customize_settings($cookie);
        $this->assertEquals(LANGUAGE, $settings['language']);
        $this->assertSame(1, $settings['wt']['test.fdb']['start']);
        $this->assertEquals('ASC', $settings['wt']['test.fdb']['dir']);

        // Truncated/invalid cookie safely returns defaults
        $defaults = set_customize_settings('invalid');
        $this->assertEquals(LANGUAGE, $defaults['language']);
    }

    public function testSqlIdentifierValidationAndQuoting()
    {
        $this->assertTrue(fb_is_valid_identifier('USERS'));
        $this->assertTrue(fb_is_valid_identifier('RDB$RELATION_FIELDS'));
        $this->assertFalse(fb_is_valid_identifier('USERS; DROP TABLE X'));
        $this->assertFalse(fb_is_valid_identifier('1INVALID'));
        $this->assertFalse(fb_is_valid_identifier("A' OR '1'='1"));
        $this->assertFalse(fb_is_valid_identifier(''));

        $this->assertEquals('"USERS"', fb_quote_identifier('USERS', 3));
        $this->assertEquals('"MY""TABLE"', fb_quote_identifier('MY"TABLE', 3));
        $this->assertFalse(fb_quote_identifier("BAD\nNAME", 3));
        $this->assertEquals('USERS', fb_quote_identifier('USERS', 1));
        $this->assertFalse(fb_quote_identifier('BAD NAME', 1));

        $this->assertTrue(fb_validate_table_name('USERS'));
        $this->assertFalse(fb_validate_table_name('USERS; DROP TABLE ITEMS'));
        $this->assertTrue(fb_validate_column_name('ITEMS', 'TITLE'));
        $this->assertFalse(fb_validate_column_name('ITEMS', 'NONEXISTENT'));

        $this->assertEquals('ASC', fb_sanitize_order_dir('ASC'));
        $this->assertEquals('DESC', fb_sanitize_order_dir('desc'));
        $this->assertEquals('ASC', fb_sanitize_order_dir('DESC; DROP TABLE USERS'));
    }

    public function testParseSimpleWhereAcceptsLegitimatePredicates()
    {
        $allowed = ['ID', 'NAME', 'CODE'];

        $parsed = fb_parse_simple_where('WHERE "ID"=42', $allowed, 3);
        $this->assertIsArray($parsed);
        $this->assertEquals('"ID" = ?', $parsed['sql']);
        $this->assertEquals(['42'], $parsed['params']);

        $parsed2 = fb_parse_simple_where("WHERE \"NAME\"='O''Brien' AND \"CODE\"=-7.5", $allowed, 3);
        $this->assertIsArray($parsed2);
        $this->assertEquals('"NAME" = ? AND "CODE" = ?', $parsed2['sql']);
        $this->assertEquals(["O'Brien", '-7.5'], $parsed2['params']);

        // Literal containing "AND" inside quotes must not break parsing
        $parsed3 = fb_parse_simple_where("WHERE \"NAME\"='Tom AND Jerry' AND \"ID\"=1", $allowed, 3);
        $this->assertIsArray($parsed3);
        $this->assertEquals('"NAME" = ? AND "ID" = ?', $parsed3['sql']);
        $this->assertEquals(['Tom AND Jerry', '1'], $parsed3['params']);

        // Optional leading WHERE (as passed to update_row)
        $parsed4 = fb_parse_simple_where('"ID"=99', $allowed, 3);
        $this->assertIsArray($parsed4);
        $this->assertEquals('"ID" = ?', $parsed4['sql']);
        $this->assertEquals(['99'], $parsed4['params']);

        // System table unquoted column name with $
        $parsed5 = fb_parse_simple_where("WHERE RDB\$FIELD_NAME='FOO'", ['RDB$FIELD_NAME'], 3);
        $this->assertIsArray($parsed5);
        $this->assertEquals('"RDB$FIELD_NAME" = ?', $parsed5['sql']);
        $this->assertEquals(['FOO'], $parsed5['params']);
    }

    public function testParseSimpleWhereRejectsSqlInjectionPayloads()
    {
        $allowed = ['ID', 'NAME'];

        $payloads = [
            'WHERE "ID"=1 OR 1=1',
            'WHERE "ID"=1 UNION SELECT * FROM RDB$RELATIONS',
            'WHERE "ID"=1; DROP TABLE USERS',
            'WHERE "ID"=1 -- comment',
            'WHERE "ID"=1 /* comment */',
            'WHERE "ID"=(SELECT 1 FROM RDB$DATABASE)',
            'WHERE "UNKNOWN_COL"=1',
            "WHERE \"NAME\"='unterminated",
            'WHERE 1=1',
            'OR 1=1',
            '',
        ];

        foreach ($payloads as $payload) {
            $this->assertFalse(
                fb_parse_simple_where($payload, $allowed, 3),
                'Expected parser to reject SQLi payload: ' . $payload
            );
        }
    }

    public function testCsrfTokenGenerationAndVerification()
    {
        $_SESSION = [];
        $token = csrf_token();
        $this->assertEquals(64, strlen($token));
        $this->assertEquals($token, csrf_token());

        $field = csrf_field();
        $this->assertStringContainsString('name="csrf_token"', $field);
        $this->assertStringContainsString($token, $field);

        $this->assertTrue(verify_csrf_token($token));
        $this->assertFalse(verify_csrf_token('wrong-token'));
        $this->assertFalse(verify_csrf_token(''));

        $_POST['csrf_token'] = $token;
        $this->assertTrue(verify_csrf_token());
        unset($_POST['csrf_token']);
    }

    public function testIsSqlCommandDisabledBlocksCommentAndWhitespaceBypasses()
    {
        $disabled = ['CREATE DATABASE', 'CREATE SCHEMA', 'DROP TABLE'];

        $this->assertEquals('CREATE DATABASE', is_sql_command_disabled('CREATE DATABASE \'foo.fdb\'', $disabled));
        $this->assertEquals('CREATE DATABASE', is_sql_command_disabled('/* bypass */ CREATE   DATABASE \'foo.fdb\'', $disabled));
        $this->assertEquals('CREATE DATABASE', is_sql_command_disabled("-- comment\ncreate\tdatabase 'foo.fdb'", $disabled));
        $this->assertEquals('DROP TABLE', is_sql_command_disabled("/* x */ drop\n  table USERS", $disabled));
        $this->assertFalse(is_sql_command_disabled('SELECT * FROM USERS', $disabled));
        $this->assertFalse(is_sql_command_disabled('SELECT \'CREATE DATABASE\' FROM RDB$DATABASE', $disabled));
    }

    public function testIsAllowedDbAndIsAllowedHostEnforceRestrictions()
    {
        $GLOBALS['ALLOWED_FILES'] = [];
        $GLOBALS['ALLOWED_DIRS'] = ['/tmp/'];

        $this->assertTrue(is_allowed_db('/tmp/test.fdb'));
        $this->assertFalse(is_allowed_db('/tmp/../etc/passwd'));
        $this->assertFalse(is_allowed_db('/etc/passwd'));
        $this->assertFalse(is_allowed_db("/tmp/test\0.fdb"));

        $GLOBALS['ALLOWED_DIRS'] = [];
        $GLOBALS['ALLOWED_HOSTS'] = ['localhost', 'firebird'];
        $this->assertTrue(is_allowed_host('localhost'));
        $this->assertTrue(is_allowed_host('FIREBIRD'));
        $this->assertFalse(is_allowed_host('169.254.169.254'));
        $GLOBALS['ALLOWED_HOSTS'] = [];
    }

    public function testUrlSessionAndJsGlobalsPreventXssAndSidLeakage()
    {
        $escaped = url_session('/database.php/"><script>alert(1)</script>');
        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;', $escaped);

        $raw = url_session('data.php?a=1&b=2', false);
        $this->assertEquals('data.php?a=1&b=2', $raw);

        $js_globals = js_global_variables();
        $this->assertStringNotContainsString('php_session_id', $js_globals);
        $this->assertStringContainsString('xml_http_request_server.php', $js_globals);

        $js_var = js_javascript_variable('string', 'test_var', "x';</script><script>alert(1)</script>");
        $this->assertStringNotContainsString('</script>', $js_var);

        $head = html_head('Test </title><script>alert(1)</script>');
        $this->assertStringNotContainsString('</title><script>', $head);
        $this->assertStringContainsString('https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/', $head);
        $this->assertStringContainsString('https://code.jquery.com/jquery-3.7.1.min.js', $head);
    }

    public function testSanitizeExportFilenamePreventsHeaderAndPathInjection()
    {
        $this->assertEquals('items-20261221.csv', sanitize_export_filename('items-20261221.csv'));
        $this->assertEquals('evil.csv', sanitize_export_filename('../../etc/evil.csv'));
        $this->assertEquals('foo__bar.csv', sanitize_export_filename("foo\"\r\n;bar.csv"));
        $this->assertEquals('export.dat', sanitize_export_filename('...'));
        $this->assertEquals('export.dat', sanitize_export_filename(''));
    }
}
