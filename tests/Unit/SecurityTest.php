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
        $this->assertStringNotContainsString('<b>', $err);

        list($out2, $err2) = exec_command('isql-fb;id', []);
        $this->assertSame([], $out2);
        $this->assertNotEmpty($err2);
        $this->assertStringNotContainsString('<b>', $err2);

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
        // Round-trip valid JSON customization payload
        $custom = get_customize_defaults();
        $custom['language'] = 'Czech';
        $custom['askdel'] = 0;
        $custom['enter'] = ['another_row' => true, 'fk_lookup' => false, 'as_new' => true];
        $custom['fk_lookups'] = ['ITEMS' => ['USER_ID' => 'NAME']];
        $custom['wt'] = ['test.fdb' => ['table' => 'ITEMS', 'start' => 25, 'order' => 'ID', 'dir' => 'DESC']];

        $encoded = serialize_customize_settings($custom);
        $decoded = set_customize_settings($encoded);
        $this->assertEquals('Czech', $decoded['language']);
        $this->assertSame(0, $decoded['askdel']);
        $this->assertTrue($decoded['enter']['another_row']);
        $this->assertFalse($decoded['enter']['fk_lookup']);
        $this->assertTrue($decoded['enter']['as_new']);
        $this->assertEquals(['ITEMS' => ['USER_ID' => 'NAME']], $decoded['fk_lookups']);
        $this->assertEquals(25, $decoded['wt']['test.fdb']['start']);
        $this->assertEquals('DESC', $decoded['wt']['test.fdb']['dir']);

        // Forged JSON cookie with traversal language, invalid direction, negative start, and control chars
        $forged = json_encode([
            'version' => get_customize_cookie_version(),
            'language' => '../inc/configuration',
            'askdel' => 1,
            'enter' => ['another_row' => 1, 'fk_lookup' => 1, 'as_new' => 0],
            'fk_lookups' => ["BAD\nTABLE" => ['COL' => 'VAL']],
            'wt' => [
                'test.fdb' => [
                    'table' => 'ITEMS',
                    'start' => -5,
                    'order' => 'ID',
                    'dir' => 'DESC;DROP',
                ],
            ],
        ]);

        $settings = set_customize_settings($forged);
        $this->assertEquals(LANGUAGE, $settings['language']);
        $this->assertSame(1, $settings['wt']['test.fdb']['start']);
        $this->assertEquals('ASC', $settings['wt']['test.fdb']['dir']);
        $this->assertArrayNotHasKey("BAD\nTABLE", $settings['fk_lookups']);

        // Legacy v3 or truncated/invalid cookie safely returns defaults
        $defaults = set_customize_settings('invalid');
        $this->assertEquals(LANGUAGE, $defaults['language']);
        $old_v3 = set_customize_settings("3\n#FFFFFF\nenglish\n\n80|6\n\n1\n1|1|0\n\n");
        $this->assertEquals(LANGUAGE, $old_v3['language']);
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
        $this->assertStringContainsString('php_csrf_token', $js_globals);

        $js_var = js_javascript_variable('string', 'test_var', "x';</script><script>alert(1)</script>");
        $this->assertStringNotContainsString('</script>', $js_var);

        $head = html_head('Test </title><script>alert(1)</script>');
        $this->assertStringNotContainsString('</title><script>', $head);
        $this->assertStringContainsString('./assets/lib/bootstrap/css/bootstrap.min.css', $head);
        $this->assertStringContainsString('./assets/lib/bootstrap/js/bootstrap.bundle.min.js', $head);
        $this->assertStringNotContainsString('jquery', strtolower($head));
    }

    public function testSanitizeExportFilenamePreventsHeaderAndPathInjection()
    {
        $this->assertEquals('items-20261221.csv', sanitize_export_filename('items-20261221.csv'));
        $this->assertEquals('evil.csv', sanitize_export_filename('../../etc/evil.csv'));
        $this->assertEquals('foo__bar.csv', sanitize_export_filename("foo\"\r\n;bar.csv"));
        $this->assertEquals('export.dat', sanitize_export_filename('...'));
        $this->assertEquals('export.dat', sanitize_export_filename(''));
    }

    public function testDirectAccessGuardsPresentInPanelsAndViews()
    {
        $root = dirname(__DIR__, 2);
        // Legacy PHP panels/ and views/ directories are fully retired in favor of Twig 3 templates/
        $this->assertDirectoryDoesNotExist($root . '/panels');
        $this->assertDirectoryDoesNotExist($root . '/views');

        $twigPanels = glob($root . '/templates/panels/*.html.twig');
        $this->assertCount(count(\FirebirdWebAdmin\View\PanelRenderer::TWIG_PANELS), $twigPanels);

        $htaccess = file_get_contents($root . '/.htaccess');
        $this->assertStringContainsString('templates', $htaccess);
        $this->assertStringContainsString('src', $htaccess);
    }

    public function testBuildDatatypeAndColdefValidateIdentifiersAndActions()
    {
        $this->assertEquals('VARCHAR (64) CHARACTER SET UTF8', build_datatype([
            'type' => 'VARCHAR',
            'size' => '64',
            'charset' => 'UTF8',
        ]));
        $this->assertEquals('DECIMAL (10,2)', build_datatype([
            'type' => 'DECIMAL',
            'prec' => '10',
            'scale' => '2',
        ]));
        $this->assertEquals('BLOB SUB_TYPE 1 SEGMENT SIZE 80 CHARACTER SET UTF8', build_datatype([
            'type' => 'BLOB',
            'stype' => '1',
            'segsize' => '80',
            'charset' => 'UTF8',
        ]));

        // Reject unknown/injected datatypes and unsafe charsets
        $this->assertEquals('', build_datatype(['type' => 'INTEGER; DROP TABLE USERS']));
        $this->assertEquals('VARCHAR (10)', build_datatype([
            'type' => 'VARCHAR',
            'size' => '10',
            'charset' => 'UTF8; DROP TABLE USERS',
        ]));

        // build_coldef quotes identifiers and allowlists FK actions
        $GLOBALS['s_coldefs'] = [
            0 => [
                'name' => 'USER_ID',
                'type' => 'INTEGER',
                'fk_table' => 'USERS',
                'fk_name' => 'FK_ITEMS_USER',
                'fk_column' => 'ID',
                'on_update' => 'CASCADE',
                'on_delete' => 'INVALID_ACTION',
                'collate' => 'UNICODE_CI',
            ],
            1 => [
                'name' => "BAD\nCOL",
                'type' => 'INTEGER',
            ],
        ];
        $coldef = build_coldef(0);
        $this->assertStringContainsString('"USER_ID"', $coldef);
        $this->assertStringContainsString('CONSTRAINT "FK_ITEMS_USER" REFERENCES "USERS" ("ID")', $coldef);
        $this->assertStringContainsString('ON UPDATE CASCADE', $coldef);
        $this->assertStringNotContainsString('INVALID_ACTION', $coldef);
        $this->assertStringContainsString('COLLATE UNICODE_CI', $coldef);
        $this->assertEquals('', build_coldef(1));
    }

    public function testTriggerCreateSourceValidatesInputs()
    {
        $sql = trigger_create_source([
            'name' => 'TRG_TEST',
            'table' => 'ITEMS',
            'status' => 'Active',
            'phase' => 'before',
            'type' => ['insert', 'invalid_event'],
            'pos' => '5',
            'source' => 'BEGIN END',
        ]);
        $this->assertStringContainsString('CREATE TRIGGER "TRG_TEST" FOR "ITEMS" Active before insert POSITION 5', $sql);
        $this->assertStringNotContainsString('invalid_event', $sql);

        // Reject control characters in trigger name or empty valid events
        $this->assertEquals('', trigger_create_source([
            'name' => "TRG\nBAD",
            'table' => 'ITEMS',
            'status' => 'Active',
            'phase' => 'before',
            'type' => ['insert'],
            'pos' => 0,
            'source' => 'BEGIN END',
        ]));
        $this->assertEquals('', trigger_create_source([
            'name' => 'TRG_TEST',
            'table' => 'ITEMS',
            'status' => 'Active',
            'phase' => 'before',
            'type' => ['not_a_real_event'],
            'pos' => 0,
            'source' => 'BEGIN END',
        ]));
    }

    public function testCsvFormulaInjectionNeutralization()
    {
        $this->assertEquals("'=SUM(A1:A2)", sanitize_csv_formula('=SUM(A1:A2)'));
        $this->assertEquals("'+1+1", sanitize_csv_formula('+1+1'));
        $this->assertEquals("'-1+1", sanitize_csv_formula('-1+1'));
        $this->assertEquals("'@SUM(1,2)", sanitize_csv_formula('@SUM(1,2)'));
        $this->assertEquals("'\t=1", sanitize_csv_formula("\t=1"));
        $this->assertEquals('normal text', sanitize_csv_formula('normal text'));
        $this->assertEquals('-42.5', sanitize_csv_formula('-42.5'));

        // csv_value neutralizes non-numeric strings but preserves numeric columns and NULL
        $this->assertEquals("\"'=1+1\";", csv_value('=1+1', false, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertEquals('-42.5;', csv_value('-42.5', true, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertEquals('"NULL";', csv_value(null, false, 'nonnum', '"', '"', 'NULL', ';'));
    }

    public function testFrontendAssetsAreSelfHostedWithStrictSelfCsp()
    {
        $root = dirname(__DIR__, 2);
        $sources = [
            'templates/layout.html.twig' => file_get_contents($root . '/templates/layout.html.twig'),
            'html_head()' => html_head('Self-hosted Asset Check'),
        ];

        $forbidden_cdns = ['cdn.jsdelivr.net', 'cdnjs.cloudflare.com', 'code.jquery.com', 'oss.maxcdn.com'];
        foreach ($sources as $label => $html) {
            foreach ($forbidden_cdns as $cdn) {
                $this->assertStringNotContainsString($cdn, $html, "External CDN $cdn still referenced in $label");
            }
            $this->assertStringNotContainsString('jquery', strtolower($html), "jQuery still referenced in $label");

            preg_match_all('/(?:src|href)="(\.\/assets\/lib\/[^"]+)"/i', $html, $matches);
            $this->assertNotEmpty($matches[1], "Expected local assets/lib/ references in $label");
            foreach ($matches[1] as $rel_path) {
                $full = $root . '/' . ltrim($rel_path, './');
                $this->assertFileExists($full, "Missing bundled asset $rel_path referenced in $label");
            }
        }

        // Verify Bootstrap 5 bundle exists and legacy jQuery / BS3 theme are removed
        $this->assertFileExists($root . '/assets/lib/bootstrap/css/bootstrap.min.css');
        $this->assertFileExists($root . '/assets/lib/bootstrap/js/bootstrap.bundle.min.js');
        $this->assertFalse(file_exists($root . '/assets/lib/jquery/jquery-3.7.1.min.js'));
        $this->assertFalse(file_exists($root . '/assets/lib/bootstrap/css/bootstrap-theme.min.css'));

        // Verify CSP allows zero external CDN hosts
        $functions_src = file_get_contents($root . '/inc/functions.inc.php');
        foreach ($forbidden_cdns as $cdn) {
            $this->assertStringNotContainsString($cdn, $functions_src, "External CDN $cdn still in inc/functions.inc.php");
        }
    }

    public function testBootstrap5MigrationHelpersAndZeroLegacyMarkup()
    {
        $this->assertStringContainsString('<svg class="fbwa-icon"', fbwa_icon('chevron-up', 'Close'));
        $this->assertStringContainsString('<svg class="fbwa-icon"', fbwa_icon('chevron-down', 'Open'));
        $this->assertStringContainsString('<svg class="fbwa-icon"', fbwa_icon('cog'));
        $this->assertEquals('', fbwa_icon('unknown'));

        $nav = get_tabmenu_top_fixed('Database');
        $this->assertStringContainsString('navbar-nav', $nav);
        $this->assertStringContainsString('nav-item', $nav);
        $this->assertStringContainsString('nav-link', $nav);
        $this->assertStringContainsString('aria-current="page"', $nav);

        $root = dirname(__DIR__, 2);
        $files = array_merge(
            glob($root . '/templates/*.twig'),
            glob($root . '/templates/partials/*.twig'),
            glob($root . '/templates/panels/*.twig'),
            glob($root . '/inc/*.php'),
            glob($root . '/src/Pages/*.php'),
            glob($root . '/js/*.js')
        );
        foreach ($files as $file) {
            $src = file_get_contents($file);
            $this->assertEquals(
                0,
                preg_match('/\b(?:glyphicon-[a-z-]+|btn-default|btn-xs|navbar-default|navbar-fixed-top|panel-default|table-condensed|control-label|form-horizontal|form-group|data-toggle=|data-dismiss=)/', $src),
                'Legacy Bootstrap 3 markup found in ' . basename($file)
            );
            if (str_ends_with($file, '.js')) {
                $this->assertStringNotContainsString('$(', $src, 'jQuery selector call found in ' . basename($file));
            }
            if (str_ends_with($file, '.php')) {
                $this->assertEquals(
                    0,
                    preg_match('/\(\s*(?:boolean|integer|double|binary)\s*\)/', $src),
                    'Deprecated PHP 8.5 non-canonical cast found in ' . basename($file)
                );
            }
        }
    }

    public function testCspNonceAndNoInlineEventHandlersInTemplates()
    {
        unset($GLOBALS['fbwa_csp_nonce']);
        $nonce = csp_nonce();
        $this->assertNotEmpty($nonce);
        $this->assertEquals($nonce, csp_nonce());
        $this->assertStringContainsString('nonce="' . $nonce . '"', csp_nonce_attr());
        $this->assertStringContainsString('nonce="' . $nonce . '"', js_global_variables());

        $csp_header = \FirebirdWebAdmin\Security\Csp::headerValue();
        $this->assertStringContainsString("script-src 'self' 'nonce-" . $nonce . "';", $csp_header);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp_header);
        $this->assertStringNotContainsString('https://', $csp_header);

        $root = dirname(__DIR__, 2);

        $files = array_merge(
            glob($root . '/*.php'),
            glob($root . '/inc/*.php'),
            glob($root . '/src/Pages/*.php'),
            glob($root . '/templates/*.twig'),
            glob($root . '/templates/partials/*.twig'),
            glob($root . '/templates/panels/*.twig')
        );
        foreach ($files as $file) {
            $src = file_get_contents($file);
            $this->assertEquals(
                0,
                preg_match('/\bon(?:click|change|submit|focus|blur)\s*=/i', $src),
                'Inline event handler found in ' . basename($file)
            );
            $this->assertEquals(
                0,
                preg_match('/href\s*=\s*["\']javascript:/i', $src),
                'javascript: URI found in ' . basename($file)
            );
        }
    }
}
