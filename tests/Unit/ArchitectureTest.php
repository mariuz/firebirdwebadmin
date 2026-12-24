<?php

use FirebirdWebAdmin\AppFactory;
use FirebirdWebAdmin\Core\CustomizationCookie;
use FirebirdWebAdmin\Core\ErrorReporter;
use FirebirdWebAdmin\Core\HttpHelper;
use FirebirdWebAdmin\Core\LanguageRegistry;
use FirebirdWebAdmin\Core\PanelState;
use FirebirdWebAdmin\Core\PermissionPolicy;
use FirebirdWebAdmin\Core\RequestInput;
use FirebirdWebAdmin\Core\SessionManager;
use FirebirdWebAdmin\Core\SessionStore;
use FirebirdWebAdmin\Database\AdminServiceHelper;
use FirebirdWebAdmin\Database\Charset;
use FirebirdWebAdmin\Database\ColumnDiff;
use FirebirdWebAdmin\Database\CsvImportPlanner;
use FirebirdWebAdmin\Database\CsvSanitizer;
use FirebirdWebAdmin\Database\DatabaseDdl;
use FirebirdWebAdmin\Database\DdlBuilder;
use FirebirdWebAdmin\Database\ExportConfig;
use FirebirdWebAdmin\Database\ExportFormatter;
use FirebirdWebAdmin\Database\FirebirdConnection;
use FirebirdWebAdmin\Database\FirebirdMetadata;
use FirebirdWebAdmin\Database\IndexHelper;
use FirebirdWebAdmin\Database\IsqlRunner;
use FirebirdWebAdmin\Database\RowCrud;
use FirebirdWebAdmin\Database\SchemaObjectDdl;
use FirebirdWebAdmin\Database\SqlSplitter;
use FirebirdWebAdmin\Database\SystemTableHelper;
use FirebirdWebAdmin\Database\TableAlterDdl;
use FirebirdWebAdmin\Database\TableSchemaFilter;
use FirebirdWebAdmin\Database\UserHelper;
use FirebirdWebAdmin\Database\WatchTableHelper;
use FirebirdWebAdmin\Security\Csp;
use FirebirdWebAdmin\Security\Csrf;
use FirebirdWebAdmin\Security\Identifiers;
use FirebirdWebAdmin\Security\PathPolicy;
use FirebirdWebAdmin\Security\RedirectValidator;
use FirebirdWebAdmin\Security\SqlGuard;
use FirebirdWebAdmin\Security\WhereParser;
use FirebirdWebAdmin\View\DataFormRenderer;
use FirebirdWebAdmin\View\HexDumper;
use FirebirdWebAdmin\View\HtmlFormBuilder;
use FirebirdWebAdmin\View\JsBuilder;
use FirebirdWebAdmin\View\PageRenderer;
use FirebirdWebAdmin\View\SqlResultFormatter;
use FirebirdWebAdmin\View\PanelRenderer;
use FirebirdWebAdmin\View\TwigFactory;
use FirebirdWebAdmin\View\UiHelper;
use PHPUnit\Framework\TestCase;

class ArchitectureTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        Csp::reset();
    }

    public function testSecurityClassesWorkDirectly()
    {
        $token = Csrf::token();
        $this->assertEquals(64, strlen($token));
        $this->assertTrue(Csrf::verify($token));
        $this->assertFalse(Csrf::verify('invalid'));

        $header = Csp::headerValue();
        $this->assertStringContainsString("script-src 'self' 'nonce-" . Csp::nonce() . "';", $header);
        $this->assertStringNotContainsString('https://', $header);

        $this->assertTrue(Identifiers::isValid('USERS'));
        $this->assertEquals('"USERS"', Identifiers::quote('USERS', 3));
        $this->assertEquals('DESC', Identifiers::sanitizeOrderDir('desc'));

        $parsed = WhereParser::parse('WHERE "ID"=7', ['ID'], 3);
        $this->assertIsArray($parsed);
        $this->assertEquals('"ID" = ?', $parsed['sql']);
        $this->assertEquals(['7'], $parsed['params']);

        $this->assertEquals('DROP TABLE', SqlGuard::findDisabledCommand('/* c */ DROP TABLE X', ['DROP TABLE']));
        $this->assertTrue(PathPolicy::isAllowedHost('localhost', ['localhost']));
        $this->assertEquals('report.csv', PathPolicy::sanitizeExportFilename('../report.csv'));

        $this->assertEquals('/sql.php', RedirectValidator::safeTarget('/sql.php', 'localhost:8080'));
        $this->assertEquals('http://localhost:8080/data.php', RedirectValidator::safeTarget('http://localhost:8080/data.php', 'localhost:8080'));
        $this->assertEquals('database.php', RedirectValidator::safeTarget('//evil.example/steal', 'localhost:8080'));
        $this->assertEquals('database.php', RedirectValidator::safeTarget('https://evil.example/phish', 'localhost:8080'));
        $this->assertEquals('database.php', RedirectValidator::safeTarget("javascript:alert(1)", 'localhost:8080'));

        $this->assertEquals('firebird:/data/test.fdb', FirebirdConnection::buildDsn('/data/test.fdb', 'firebird'));
        $this->assertEquals('/data/test.fdb', FirebirdConnection::buildDsn('/data/test.fdb', ''));
        $this->assertFalse(SessionManager::isHttps());

        $alerts = PageRenderer::buildAlerts([
            'info_strings' => ['Error' => 'Error', 'Message' => 'Message'],
            'error' => 'Boom',
            'message' => 'Saved',
        ]);
        $this->assertCount(2, $alerts);
        $this->assertEquals('danger', $alerts[0]['type']);
        $this->assertEquals('info', $alerts[1]['type']);
    }

    public function testDatabaseCoreAndViewClassesWorkDirectly()
    {
        $stmts = SqlSplitter::split("SET TERM !! ;\nEXECUTE BLOCK AS BEGIN END!!\nSET TERM ; !!");
        $this->assertCount(1, $stmts);

        $this->assertTrue(Charset::isTextBlob('hello'));
        $this->assertFalse(Charset::isTextBlob("a\0b"));
        $this->assertEquals('VARCHAR (32) CHARACTER SET UTF8', DdlBuilder::buildDatatype([
            'type' => 'VARCHAR',
            'size' => 32,
            'charset' => 'UTF8',
        ]));
        $this->assertEquals("'=1+1", CsvSanitizer::sanitizeFormula('=1+1'));
        $this->assertEquals('-3.14', CsvSanitizer::sanitizeFormula('-3.14'));

        $this->assertEquals('Czech', LanguageRegistry::sanitize('czech'));
        $this->assertEquals('english', LanguageRegistry::sanitize('../../etc/passwd'));

        $serialized = CustomizationCookie::serialize(['language' => 'German', 'askdel' => 0]);
        $parsed = CustomizationCookie::parse($serialized, get_customize_defaults());
        $this->assertEquals('german', $parsed['language']);
        $this->assertSame(0, $parsed['askdel']);

        $this->assertStringContainsString('<svg class="fbwa-icon"', UiHelper::icon('cog'));

        // Verify SessionStore defaults, HIDE_PANELS filtering, and global sync
        $defaults = SessionStore::defaults($GLOBALS['ptitle_strings'], $GLOBALS['adm_strings'], ['db_delete']);
        $this->assertTrue($defaults['s_init']);
        $this->assertFalse($defaults['s_connected']);
        $dbPanelNames = array_column($defaults['s_database_panels'], 0);
        $this->assertContains('db_login', $dbPanelNames);
        $this->assertNotContains('db_delete', $dbPanelNames);

        SessionStore::initialize($GLOBALS['ptitle_strings'], $GLOBALS['adm_strings'], []);
        $this->assertTrue($_SESSION['s_init']);
        $this->assertTrue($GLOBALS['s_init']);
        $GLOBALS['s_page'] = 'SQL';
        SessionStore::persistGlobals();
        $this->assertEquals('SQL', $_SESSION['s_page']);

        SessionStore::cleanupConnectionState();
        $this->assertSame([], $GLOBALS['s_tables']);
        $this->assertSame('', $GLOBALS['s_user_name']);

        // Verify PanelRenderer lists all 35 migrated Twig panels and legacy panels/ is gone
        $this->assertCount(35, PanelRenderer::TWIG_PANELS);
        foreach (PanelRenderer::TWIG_PANELS as $panelName) {
            $this->assertTrue(PanelRenderer::supports($panelName), "Expected PanelRenderer to support $panelName");
            $this->assertFileExists(dirname(__DIR__, 2) . '/templates/panels/' . $panelName . '.html.twig');
        }
        $this->assertFalse(PanelRenderer::supports('nonexistent_panel'));

        // Verify FirebirdMetadata catalog, server parsing, and datatype formatting
        $this->assertContains('UTF8', FirebirdMetadata::presetCharsets());
        $this->assertEquals('UTF-8', FirebirdMetadata::charsetToPhpEncoding('UTF8'));
        $this->assertEquals('Windows-1250', FirebirdMetadata::charsetToPhpEncoding('win1250'));
        $this->assertNull(FirebirdMetadata::charsetToPhpEncoding('NONE'));
        $this->assertContains('RDB$RELATIONS', FirebirdMetadata::systemTables());
        $this->assertContains('SELECT', FirebirdMetadata::reservedWords());
        $this->assertSame(['FB', '50'], FirebirdMetadata::parseServerInfo('FB_5.0'));
        $this->assertSame(['', 0], FirebirdMetadata::parseServerInfo('other'));
        $this->assertEquals('NUMERIC', FirebirdMetadata::resolveDatatype(8, 1));
        $this->assertEquals('DECIMAL', FirebirdMetadata::resolveDatatype(16, 2));
        $this->assertEquals('BLOB', FirebirdMetadata::resolveDatatype(261, 1));
        $this->assertEquals('VARCHAR(64)', FirebirdMetadata::formatTypeString(['type' => 'VARCHAR', 'size' => 64]));
        $this->assertEquals('DECIMAL(10,2)', FirebirdMetadata::formatTypeString(['type' => 'DECIMAL', 'prec' => 10, 'scale' => 2]));
        $this->assertTrue(FirebirdMetadata::isNumericType('BIGINT'));
        $this->assertFalse(FirebirdMetadata::isNumericType('VARCHAR'));

        // Verify PermissionPolicy panel access checks
        $panelGroups = [
            [['db_login', 'Login', 'open'], ['db_delete', 'Delete', 'close']],
            [['adm_backup', 'Backup', 'open']],
        ];
        $this->assertTrue(PermissionPolicy::canAccessPanel('USER1', 'db_login', false, false, $panelGroups, [], false));
        $this->assertFalse(PermissionPolicy::canAccessPanel('USER1', 'db_delete', false, false, $panelGroups, [], false));
        $this->assertFalse(PermissionPolicy::canAccessPanel('USER1', 'adm_backup', true, false, $panelGroups, [], false));
        $this->assertFalse(PermissionPolicy::canAccessPanel('USER1', 'adm_backup', true, true, $panelGroups, ['adm_backup'], true));
        $this->assertTrue(PermissionPolicy::canAccessPanel('SYSDBA', 'adm_backup', true, true, $panelGroups, ['adm_backup'], true));
        $this->assertFalse(PermissionPolicy::canAccessPanel('SYSDBA', 'adm_backup', true, true, $panelGroups, ['adm_backup'], false));

        // Verify IsqlRunner rejects missing binary cleanly without leaking temp files
        [$isqlOut, $isqlErr] = IsqlRunner::execute('SELECT 1 FROM RDB$DATABASE;', 'SYSDBA', 'secret', 'test.fdb', 'localhost', '/nonexistent_bin_dir/', TMPPATH);
        $this->assertSame([], $isqlOut);
        $this->assertNotEmpty($isqlErr);

        // Verify ExportConfig defaults, suffix rewriting, placeholders, MIME types, and validation
        $expDefaults = ExportConfig::defaults(['USERS', 'ITEMS'], 'Y-m-d', 'H:i:s');
        $this->assertEquals('csv', $expDefaults['format']);
        $this->assertSame(['USERS', 'ITEMS'], $expDefaults['source']['dbtables']);
        $this->assertFalse($expDefaults['general']['ignore_blobs']);
        $this->assertEquals('export.sql', ExportConfig::fixFilenameSuffix('export.csv', 'sql'));
        $this->assertEquals('text/csv', ExportConfig::mimetype('csv'));
        $this->assertEquals('text/sql', ExportConfig::mimetype('sql'));
        $this->assertEquals('application/octet-stream', ExportConfig::mimetype('ext'));
        $this->assertEquals("a\nb\tc \\", ExportConfig::replaceEscapeSequences('a\nb\tc\s\\\\'));
        $this->assertEquals('mydb_USERS_20260102', ExportConfig::replacePlaceholders('__DB_____TABLE___%Y%m%d', 'mydb', 'USERS', mktime(0, 0, 0, 1, 2, 2026)));
        $this->assertEquals('abc', ExportConfig::prepareValue('abc   ', 'CHAR'));
        $this->assertSame(['', 'Select a table'], ExportConfig::validate($expDefaults, 'Select a table'));

        // Verify HtmlFormBuilder null-safe escaping and attribute allowlisting
        $tf = HtmlFormBuilder::textField('q', 20, 50, '"<script>', 'text', ['data-action' => 'test', 'bad attr' => 'drop']);
        $this->assertStringContainsString('value="&quot;&lt;script&gt;"', $tf);
        $this->assertStringContainsString('data-action="test"', $tf);
        $this->assertStringNotContainsString('bad attr', $tf);
        $sel = HtmlFormBuilder::selectList('lang', ['English', 'Czech'], null, true);
        $this->assertStringContainsString('<option />', $sel);
        $this->assertStringContainsString('<option value="Czech">Czech</option>', $sel);
        $cb = HtmlFormBuilder::checkbox('flag', '1', true);
        $this->assertStringContainsString(' checked', $cb);
        $this->assertEquals('href="#" data-action="comment-area"', HtmlFormBuilder::renderLinkAttrs('data-action="comment-area"'));

        // Verify RowCrud parameterized INSERT/UPDATE builders, default extraction, and dependency HTML
        $ins = RowCrud::buildInsertStatement('USERS', ['ID', 'NAME'], 2, ['ID', 'NAME'], 3);
        $this->assertEquals('', $ins['error']);
        $this->assertEquals('INSERT INTO "USERS" ("ID", "NAME") VALUES (?, ?)', $ins['sql']);

        $badIns = RowCrud::buildInsertStatement('USERS', ['EVIL_COL'], 1, ['ID', 'NAME'], 3);
        $this->assertEquals('Invalid column name', $badIns['error']);

        $upd = RowCrud::buildUpdateStatement('USERS', ['NAME'], 'WHERE "ID"=42', ['ID', 'NAME'], 3);
        $this->assertEquals('', $upd['error']);
        $this->assertEquals('UPDATE "USERS" SET "NAME"=? WHERE "ID" = ?', $upd['sql']);
        $this->assertSame(['42'], $upd['whereParams']);

        $this->assertEquals('ACTIVE', RowCrud::extractFieldDefault("DEFAULT 'ACTIVE'"));
        $this->assertStringContainsString('&lt;b&gt;VIEW&lt;/b&gt;', RowCrud::formatDependenciesHtml([['type' => '<b>VIEW</b>', 'name' => 'V_TEST']]));

        // Verify PanelState helpers
        $this->assertEquals('s_data_panels', PanelState::panelArrayForScript('/data'));
        $this->assertEquals('s_sql_panels', PanelState::panelArrayForScript('/sql.php'));
        $this->assertSame(1, PanelState::findPanelIndex([['a', 'A', 'open'], ['b', 'B', 'close']], 'b'));
        $this->assertFalse(PanelState::findPanelIndex([['a', 'A', 'open']], 'missing'));
        $this->assertSame(['c', 'a', 'b'], PanelState::moveToTop(['a', 'b', 'c'], 2));
        $this->assertSame(5, PanelState::maxKey([2 => 'x', 5 => 'y']));
        $this->assertNull(PanelState::maxKey([]));
        $this->assertEquals('****', PanelState::passwordStars('test'));
        $this->assertEquals('Firebird Web Admin / SQL: emp.fdb', PanelState::buildPageTitle('SQL', true, 'emp.fdb'));

        // Verify RequestInput trimming, GET urldecode, array passthrough, and superglobal allowlisting
        $this->assertEquals('hello', RequestInput::get('q', 'POST', ['q' => '  hello  ']));
        $this->assertEquals('a b', RequestInput::get('q', 'GET', ['q' => 'a+b']));
        $this->assertSame(['1', '2'], RequestInput::get('ids', 'POST', ['ids' => ['1', '2']]));
        $this->assertNull(RequestInput::get('PATH', 'ENV'));
        $this->assertEquals('fallback', RequestInput::getString('missing', 'POST', 'fallback', []));

        // Verify ColumnDiff POST parsing and modification detection
        $parsedCol = ColumnDiff::parseColumnDefFromPost([
            'cd_def_name0' => 'username',
            'cd_def_type0' => 'VARCHAR',
            'cd_def_size0' => ' 64 ',
            'cd_def_charset0' => 'UTF8',
            'cd_def_notnull0' => '1',
        ], 0);
        $this->assertEquals('USERNAME', $parsedCol['name']);
        $this->assertEquals('VARCHAR', $parsedCol['type']);
        $this->assertEquals('64', $parsedCol['size']);
        $this->assertEquals('1', $parsedCol['notnull']);
        $this->assertTrue(ColumnDiff::isDatatypeModified(['type' => 'VARCHAR', 'size' => '32'], ['type' => 'VARCHAR', 'size' => '64']));
        $this->assertFalse(ColumnDiff::isDatatypeModified(['type' => 'INTEGER'], ['type' => 'INTEGER']));
        $this->assertTrue(ColumnDiff::isForeignKeyModified(['fk_table' => 'USERS'], ['fk_table' => 'ACCOUNTS']));
        $this->assertFalse(ColumnDiff::isForeignKeyModified(['fk_table' => 'USERS'], ['fk_table' => 'USERS']));

        // Verify JsBuilder CSP nonces, JSON encoding, and identifier validation
        $focusJs = JsBuilder::giveFocus('f', 'x');
        $this->assertStringContainsString('nonce="' . Csp::nonce() . '"', $focusJs);
        $this->assertStringContainsString('document.forms["f"]', $focusJs);
        $this->assertEquals('', JsBuilder::jsVariable('string', 'bad;name', '1'));
        $this->assertStringContainsString('var ok_var="\u003Cscript\u003E";', JsBuilder::jsVariable('string', 'ok_var', '<script>'));

        // Verify HexDumper binary formatting
        $hexRows = HexDumper::formatRows("Hello\x00World!");
        $this->assertCount(1, $hexRows);
        $this->assertEquals('00000000', $hexRows[0]['offset']);
        $this->assertStringStartsWith('48 65 6c 6c 6f 00 57', $hexRows[0]['hex']);
        $this->assertEquals('Hello.World!', $hexRows[0]['ascii']);
        $this->assertSame([], HexDumper::formatRows(''));

        // Verify HttpHelper download headers, standalone HTML head, and Firebird error formatting
        $dlHeaders = HttpHelper::exportDownloadHeaders("text/csv\r\nX-Evil: 1", '../../report.csv');
        $this->assertEquals('nosniff', $dlHeaders['X-Content-Type-Options']);
        $this->assertEquals('text/csvX-Evil: 1', $dlHeaders['Content-Type']);
        $this->assertEquals('attachment; filename="report.csv"', $dlHeaders['Content-Disposition']);
        $headHtml = HttpHelper::htmlHead('<script>x</script>', 'UTF-8');
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $headHtml);
        $this->assertStringContainsString('./assets/lib/bootstrap/css/bootstrap.min.css', $headHtml);
        $fbErrHtml = HttpHelper::formatFirebirdError('f.php', 10, 'SELECT <1>', 'Err');
        $this->assertStringContainsString('SELECT &lt;1&gt;', $fbErrHtml);

        // Verify TableSchemaFilter table/column/blob/charset helpers
        $sampleTables = [
            'USERS' => ['is_view' => false, 'owner' => 'ALICE', 'privileges' => ['S', 'I']],
            'V_USERS' => ['is_view' => true, 'owner' => 'SYSDBA', 'privileges' => ['S']],
            'SECRET' => ['is_view' => false, 'owner' => 'SYSDBA', 'privileges' => []],
        ];
        $this->assertSame(['USERS', 'SECRET'], TableSchemaFilter::filterTables($sampleTables, 'SYSDBA', ['noviews']));
        $this->assertSame(['V_USERS'], TableSchemaFilter::filterTables($sampleTables, 'SYSDBA', ['views']));
        $this->assertSame(['USERS'], TableSchemaFilter::filterTables($sampleTables, 'ALICE', ['owner', 'noviews']));
        $this->assertSame(['USERS', 'V_USERS'], TableSchemaFilter::filterTables($sampleTables, 'ALICE', ['select']));
        $sampleFields = ['USERS' => [['name' => 'ID', 'type' => 'INTEGER'], ['name' => 'BIO', 'type' => 'BLOB']]];
        $this->assertSame(['ID', 'BIO'], TableSchemaFilter::columnNames($sampleFields, 'USERS'));
        $this->assertTrue(TableSchemaFilter::hasBlobColumn($sampleFields, 'USERS'));
        $this->assertFalse(TableSchemaFilter::hasBlobColumn($sampleFields, 'MISSING'));
        $sampleCharsets = [1 => ['name' => 'UTF8', 'collations' => ['UNICODE', 'UTF8']]];
        $this->assertSame(['UTF8'], TableSchemaFilter::charsetNames($sampleCharsets));
        $this->assertSame(['UNICODE', 'UTF8'], TableSchemaFilter::collationNames($sampleCharsets));

        // Verify ErrorReporter filtering and escaped formatting
        $this->assertTrue(ErrorReporter::shouldIgnore(E_WARNING, 'ibase_query(): failed', E_ALL));
        $this->assertTrue(ErrorReporter::shouldIgnore(E_NOTICE, 'notice', E_ERROR));
        $this->assertFalse(ErrorReporter::shouldIgnore(E_WARNING, 'real warning', E_ALL));
        $this->assertTrue(ErrorReporter::isFatalError(E_ERROR));
        $this->assertFalse(ErrorReporter::isFatalError(E_WARNING));
        $this->assertStringContainsString('&lt;b&gt;bad&lt;/b&gt;', ErrorReporter::formatAlertLine(E_WARNING, '<b>bad</b>', 'a.php', 12));
    }

    public function testTwigAndSlimBootstrapWhenDependenciesInstalled()
    {
        if (!class_exists(\Twig\Environment::class) || !class_exists(\Slim\Factory\AppFactory::class)) {
            $this->assertTrue(true);
            return;
        }

        $twig = TwigFactory::create();
        $html = $twig->render('layout.html.twig', [
            'title' => 'Test <script>alert(1)</script>',
            'version' => VERSION,
            'year' => 2026,
            'connected' => false,
            'active_page' => 'Database',
            'nav_items' => [
                ['key' => 'Database', 'label' => 'Database', 'href' => 'database.php'],
            ],
            'alerts' => [
                ['type' => 'info', 'title' => 'Info', 'body' => '<b>escaped</b>'],
            ],
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;b&gt;escaped&lt;/b&gt;', $html);
        $this->assertStringContainsString('./assets/lib/bootstrap/css/bootstrap.min.css', $html);

        // Compile all 35 Twig panel templates + popup/iframe templates to guarantee valid Twig syntax
        foreach (PanelRenderer::TWIG_PANELS as $panelName) {
            $tpl = $twig->load('panels/' . $panelName . '.html.twig');
            $this->assertNotNull($tpl);
        }

        // Render iframe_content and showblob Twig 3 templates with XSS auto-escaping
        $iframeHtml = $twig->render('iframe_content.html.twig', [
            'title' => 'FirebirdWebAdmin ' . VERSION,
            'charset' => 'UTF-8',
            'error_label' => 'Error',
            'error' => '<script>err</script>',
            'content' => '<b>metadata</b>',
        ]);
        $this->assertStringNotContainsString('<script>err</script>', $iframeHtml);
        $this->assertStringContainsString('&lt;b&gt;metadata&lt;/b&gt;', $iframeHtml);

        $blobHtml = $twig->render('showblob.html.twig', [
            'title' => 'Blob <test>',
            'charset' => 'UTF-8',
            'bg_color' => '#FFFFFF',
            'resize_js_html' => '',
            'action_url' => '/showblob.php',
            'table' => 'USERS',
            'col' => 'BIO',
            'where' => 'WHERE "ID"=1',
            'blobtype_select_html' => '<select name="blobtype"></select>',
            'mode' => 'hex',
            'image_url' => '',
            'content' => '',
            'hex_rows' => HexDumper::formatRows("AB\x00<"),
        ]);
        $this->assertStringContainsString('41 42 00 3c', $blobHtml);
        $this->assertStringContainsString('AB.&lt;', $blobHtml);

        // Render DataFormRenderer via Twig 3 and verify XSS auto-escaping and BLOB multipart
        $dataFormHtml = DataFormRenderer::render([
            'table' => 'USERS',
            'prefix' => 'dt_enter',
            'job' => 'enter',
            'action_url' => '/data',
            'headline' => 'Table: USERS <script>',
            'fields' => [
                ['name' => 'ID', 'type' => 'INTEGER'],
                ['name' => 'NOTE', 'type' => 'BLOB', 'stype' => 1],
            ],
            'values' => ['42', '<b>safe</b>'],
            'buttons' => [['type' => 'submit', 'name' => 'insert', 'value' => 'Insert']],
            'checkboxes' => [['name' => 'more', 'checked' => true, 'label' => 'Insert another']],
        ], $twig);
        $this->assertStringContainsString('enctype="multipart/form-data"', $dataFormHtml);
        $this->assertStringNotContainsString('<script>', $dataFormHtml);
        $this->assertStringContainsString('&lt;b&gt;safe&lt;/b&gt;', $dataFormHtml);
        $this->assertStringContainsString('name="dt_enter_field_0"', $dataFormHtml);
        $this->assertStringContainsString('name="dt_enter_insert"', $dataFormHtml);

        $app = AppFactory::create($twig);
        $request = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', '/health');
        $response = $app->handle($request);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        $this->assertStringContainsString("script-src 'self' 'nonce-", $response->getHeaderLine('Content-Security-Policy'));
        $this->assertStringContainsString('"status":"ok"', (string) $response->getBody());

        // Verify CsrfMiddleware blocks POST without CSRF token and still attaches security headers
        $postReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('POST', '/health');
        $postResp = $app->handle($postReq);
        $this->assertEquals(403, $postResp->getStatusCode());
        $this->assertEquals('nosniff', $postResp->getHeaderLine('X-Content-Type-Options'));

        // Verify POST with valid CSRF token passes CsrfMiddleware (and hits 405 on GET-only route)
        $validPostReq = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('POST', '/health')
            ->withHeader('X-CSRF-Token', Csrf::token());
        $validPostResp = $app->handle($validPostReq);
        $this->assertEquals(405, $validPostResp->getStatusCode());
        $this->assertEquals('nosniff', $validPostResp->getHeaderLine('X-Content-Type-Options'));

        // Verify GET / redirects to database.php with security headers
        $homeReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', '/');
        $homeResp = $app->handle($homeReq);
        $this->assertEquals(302, $homeResp->getStatusCode());
        $this->assertEquals('database.php', $homeResp->getHeaderLine('Location'));
        $this->assertEquals('nosniff', $homeResp->getHeaderLine('X-Content-Type-Options'));

        // Verify AuthController rejects GET /logout.php without valid CSRF, then logs out with valid CSRF
        $badLogoutReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', '/logout.php');
        $this->assertEquals(403, $app->handle($badLogoutReq)->getStatusCode());

        $tok = Csrf::token();
        $_SESSION['s_connected'] = true;
        $goodLogoutReq = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('GET', '/logout.php')
            ->withQueryParams(['csrf' => $tok]);
        $goodLogoutResp = $app->handle($goodLogoutReq);
        $this->assertEquals(302, $goodLogoutResp->getStatusCode());
        $this->assertEquals('database.php', $goodLogoutResp->getHeaderLine('Location'));
        $this->assertSame([], $_SESSION);

        // Verify SettingsController updates language and rejects open-redirect Referer
        $_SESSION = [];
        $settingsTok = Csrf::token();
        $settingsReq = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('POST', '/settings.php')
            ->withHeader('Host', 'localhost:8080')
            ->withHeader('Referer', 'https://evil.example/redirect')
            ->withParsedBody([
                'csrf_token' => $settingsTok,
                'usr_cust_save' => 'Save',
                'usr_cust_language' => 'Czech',
                'usr_cust_askdel' => 'Yes',
            ]);
        $settingsResp = $app->handle($settingsReq);
        $this->assertEquals(302, $settingsResp->getStatusCode());
        $this->assertEquals('database.php', $settingsResp->getHeaderLine('Location'));
        $this->assertEquals('Czech', $_SESSION['s_cust']['language']);

        // Verify PanelController toggles panel open/close in session
        $_SESSION['s_page'] = 'SQL';
        $_SESSION['s_referer'] = '/sql.php';
        $_SESSION['s_sql_panels'] = [
            0 => ['sql_enter', 'Enter', 'open'],
            1 => ['sql_output', 'Output', 'close'],
        ];
        $toggleReq = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('GET', '/toggle_fold_panel.php')
            ->withQueryParams(['p' => '1', 'd' => 'open']);
        $toggleResp = $app->handle($toggleReq);
        $this->assertEquals(302, $toggleResp->getStatusCode());
        $this->assertEquals('/sql.php', $toggleResp->getHeaderLine('Location'));
        $this->assertEquals('open', $_SESSION['s_sql_panels'][1][2]);

        // Verify Slim 4 PageController dispatches all 7 main pages (extensionless & legacy .php) via Twig 3
        $_SESSION = [];
        foreach (['/database', '/database.php', '/sql', '/tables', '/data', '/accessories', '/users', '/admin'] as $route) {
            $pageReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', $route);
            $pageResp = $app->handle($pageReq);
            $this->assertEquals(200, $pageResp->getStatusCode(), "Expected 200 on $route");
            $this->assertEquals('nosniff', $pageResp->getHeaderLine('X-Content-Type-Options'));
            $this->assertStringContainsString("script-src 'self' 'nonce-", $pageResp->getHeaderLine('Content-Security-Policy'));
            $body = (string) $pageResp->getBody();
            $this->assertStringContainsString('FirebirdWebAdmin', $body);
            $this->assertStringContainsString('./assets/lib/bootstrap/css/bootstrap.min.css', $body);
            $this->assertStringContainsString('php_csrf_token', $body);
            $this->assertStringContainsString('php_xml_http_request_server_url', $body);
            $this->assertStringContainsString('./js/miscellaneous.js', $body);
        }

        // Verify POST to Slim-routed page without CSRF is blocked by CsrfMiddleware
        $csrfBlockReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('POST', '/database');
        $this->assertEquals(403, $app->handle($csrfBlockReq)->getStatusCode());

        // Verify unauthenticated auxiliary blob endpoints return 403 cleanly
        foreach (['/showblob.php', '/showimage.php'] as $auxRoute) {
            $auxReq = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', $auxRoute);
            $auxResp = $app->handle($auxReq);
            $this->assertEquals(403, $auxResp->getStatusCode(), "Expected 403 on $auxRoute when disconnected");
            $this->assertEquals('nosniff', $auxResp->getHeaderLine('X-Content-Type-Options'));
        }

        // Verify Slim 4 RpcController on /rpc and /inc/xml_http_request_server.php
        foreach (['/rpc', '/inc/xml_http_request_server.php'] as $rpcRoute) {
            $rpcGet = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('GET', $rpcRoute);
            $this->assertEquals(405, $app->handle($rpcGet)->getStatusCode(), "Expected 405 on GET $rpcRoute");

            $rpcNoCsrf = (new \Slim\Psr7\Factory\ServerRequestFactory())
                ->createServerRequest('POST', $rpcRoute)
                ->withParsedBody(['f' => 'sql_buffer', 'p0' => '0']);
            $this->assertEquals(403, $app->handle($rpcNoCsrf)->getStatusCode(), "Expected 403 without CSRF on $rpcRoute");
        }

        $_SESSION = ['s_connected' => false, 's_sql_buffer' => ['SELECT 1 FROM RDB$DATABASE'], 's_sql_pointer' => 0];
        $rpcTok = Csrf::token();
        $rpcBadFn = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('POST', '/rpc')
            ->withHeader('X-CSRF-Token', $rpcTok)
            ->withParsedBody(['f' => 'phpinfo']);
        $this->assertEquals(400, $app->handle($rpcBadFn)->getStatusCode());

        $rpcUnauth = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('POST', '/rpc')
            ->withHeader('X-CSRF-Token', $rpcTok)
            ->withParsedBody(['f' => 'sql_buffer', 'p0' => '0']);
        $this->assertEquals(403, $app->handle($rpcUnauth)->getStatusCode());

        $_SESSION['s_connected'] = true;
        $rpcGood = (new \Slim\Psr7\Factory\ServerRequestFactory())
            ->createServerRequest('POST', '/rpc')
            ->withHeader('X-CSRF-Token', $rpcTok)
            ->withParsedBody(['f' => 'sql_buffer', 'p0' => '0']);
        $rpcGoodResp = $app->handle($rpcGood);
        $this->assertEquals(200, $rpcGoodResp->getStatusCode());
        $this->assertEquals('nosniff', $rpcGoodResp->getHeaderLine('X-Content-Type-Options'));
        $this->assertStringContainsString('SELECT 1 FROM RDB$DATABASE', (string) $rpcGoodResp->getBody());
    }

    public function testExportFormatterAndStaticRpcJs(): void
    {
        // CSV formatting with formula neutralization & quote escaping
        $this->assertSame('"\'=1+1";', ExportFormatter::csvValue('=1+1', false, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertSame('42;', ExportFormatter::csvValue(42, true, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertSame('"42";', ExportFormatter::csvValue(42, true, 'all', '"', '"', 'NULL', ';'));
        $this->assertSame('"a""b";', ExportFormatter::csvValue('a"b', false, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertSame('"NULL";', ExportFormatter::csvValue(null, false, 'nonnum', '"', '"', 'NULL', ';'));
        $this->assertSame("a;b\n", ExportFormatter::csvLine('a;b;', ';', "\n"));

        // SQL column clause & INSERT statement building
        $this->assertSame('', ExportFormatter::sqlColumnsClause(['ID', 'NAME'], false, false));
        $this->assertSame('(ID, NAME)', ExportFormatter::sqlColumnsClause(['ID', 'NAME'], true, false));
        $this->assertSame('("ID", "A""B")', ExportFormatter::sqlColumnsClause(['ID', 'A"B'], true, true));

        $insert = ExportFormatter::sqlInsertStatement(
            'USERS',
            '(ID, NAME, NOTE)',
            [7, "O'Reilly", null],
            [true, false, false],
            'NULL',
            "\n"
        );
        $this->assertSame("INSERT INTO USERS (ID, NAME, NOTE) VALUES (7, 'O''Reilly', NULL);\n", $insert);

        // SQL dump header formatting (single table, multi-table, multi-line query)
        $hdrTable = ExportFormatter::sqlExportHeader('4.9.0', 'localhost', '/db/app.fdb', ['option' => 'table', 'table' => 'USERS'], "\n", '2026-12-23 12:00:00');
        $this->assertStringContainsString('-- FirebirdWebAdmin 4.9.0 - SQL-Dump', $hdrTable);
        $this->assertStringContainsString('-- Database: localhost:/db/app.fdb', $hdrTable);
        $this->assertStringContainsString('-- Source:   data from table USERS', $hdrTable);

        $hdrQuery = ExportFormatter::sqlExportHeader('4.9.0', '', '/db/app.fdb', ['option' => 'query', 'query' => "SELECT 1\nFROM RDB\$DATABASE"], "\n", '2026-12-23 12:00:00');
        $this->assertStringContainsString("-- SELECT 1\n-- FROM RDB\$DATABASE\n", $hdrQuery);

        // Table SELECT query building with BLOB & computed column handling
        $fields = [
            ['name' => 'ID', 'type' => 'INTEGER'],
            ['name' => 'TEXT_BLOB', 'type' => 'BLOB', 'stype' => 1],
            ['name' => 'BIN_BLOB', 'type' => 'BLOB', 'stype' => 0],
            ['name' => 'FULL_NAME', 'type' => 'VARCHAR', 'comp' => true],
        ];
        $res = ExportFormatter::buildTableSelectQuery('USERS', $fields, 'sql', false, false, 3);
        $this->assertSame('SELECT "ID","TEXT_BLOB" FROM "USERS"', $res['query']);
        $this->assertTrue($res['skippedBinaryBlobs']);

        $resIgnore = ExportFormatter::buildTableSelectQuery('USERS', $fields, 'sql', true, true, 3);
        $this->assertSame('SELECT "ID","FULL_NAME" FROM "USERS"', $resIgnore['query']);
        $this->assertFalse($resIgnore['skippedBinaryBlobs']);

        // Filename formatting
        $this->assertSame('query.csv', ExportFormatter::formatExportFilename(['source' => ['option' => 'query']], 'app.fdb'));
        $this->assertSame(
            'USERS-20261223.csv',
            ExportFormatter::formatExportFilename(
                ['source' => ['option' => 'table', 'table' => 'USERS'], 'target' => ['filename' => '__TABLE__-%Y%m%d']],
                'app.fdb',
                gmmktime(0, 0, 0, 12, 23, 2026)
            )
        );

        // Verify consolidated static RPC helpers live in js/miscellaneous.js and legacy PHP wrappers emit no inline JS
        $miscJs = (string) file_get_contents(dirname(__DIR__, 2) . '/js/miscellaneous.js');
        foreach ([
            'function checkColConstraint(',
            'function requestClosedPanel(',
            'function requestDetail(',
            'function closeDetail(',
            'function getFilterFields(',
            'function getFilterValues(',
            'function replaceExportFormatOptions(',
            'function requestSqlBuffer(',
            'function putSqlBuffer(',
        ] as $fnSignature) {
            $this->assertStringContainsString($fnSignature, $miscJs);
        }
        $this->assertSame('', js_request_close_panel());
        $this->assertSame('', js_request_details());
        $this->assertSame('', js_data_export());
        $this->assertSame('', js_checkColConstraint());
    }

    public function testWatchTableHelper(): void
    {
        $fields = [
            ['name' => 'ID', 'type' => 'INTEGER', 'primary' => 'Yes'],
            ['name' => 'LABEL', 'type' => 'VARCHAR', 'unique' => 'Yes'],
            ['name' => 'NOTES', 'type' => 'BLOB', 'stype' => 1],
            ['name' => 'PHOTO', 'type' => 'BLOB', 'stype' => 0],
        ];

        $this->assertSame(['ID', 'LABEL', 'NOTES', 'PHOTO'], WatchTableHelper::allColumns($fields));
        $this->assertSame(['NOTES', 'PHOTO'], WatchTableHelper::blobLinkColumns($fields));
        $this->assertSame(['NOTES' => 'text', 'PHOTO' => 'hex'], WatchTableHelper::defaultBlobModes($fields));
        $this->assertSame(['ID' => 'INTEGER', 'NOTES' => 'BLOB'], WatchTableHelper::columnTypes($fields, ['ID', 'NOTES', 'MISSING']));

        // Key WHERE clause quotes identifiers and escapes strings
        $where = WatchTableHelper::buildKeyWhereClause($fields, ['ID' => 42, 'LABEL' => "O'Brien"], 3);
        $this->assertSame("WHERE \"ID\"=42 AND \"LABEL\"='O''Brien'", $where);
        $this->assertSame('', WatchTableHelper::buildKeyWhereClause([['name' => 'X', 'type' => 'INTEGER']], ['X' => 1], 3));

        // Paginated SELECT query filters invalid columns and clamps start/rows
        $sql = WatchTableHelper::buildSelectQuery(
            'ITEMS',
            ['ID', 'LABEL', 'INJECTED;DROP'],
            ['ID', 'LABEL', 'NOTES'],
            '"ID" > 0',
            'ID',
            'desc',
            0,
            10,
            3
        );
        $this->assertSame('SELECT "ID","LABEL" FROM "ITEMS" WHERE "ID" > 0 ORDER BY "ID" DESC ROWS 1 TO 10', $sql);

        // Pagination bounds
        $pg = WatchTableHelper::computePagination(1, 10, 25);
        $this->assertSame(['start' => 1, 'end' => 10, 'hasPrev' => false, 'hasNext' => true, 'lastStart' => 21], $pg);
        $pgLast = WatchTableHelper::computePagination(50, 10, 25);
        $this->assertSame(25, $pgLast['start']);
        $this->assertTrue($pgLast['hasPrev']);
        $this->assertFalse($pgLast['hasNext']);

        // Primary/unique key checks and ensurePrimaryKeyColumns
        $this->assertTrue(WatchTableHelper::hasPrimaryOrUniqueKey($fields));
        $this->assertFalse(WatchTableHelper::hasPrimaryOrUniqueKey([['name' => 'A', 'type' => 'INTEGER']]));
        $pkAdded = WatchTableHelper::ensurePrimaryKeyColumns($fields, ['LABEL']);
        $this->assertTrue($pkAdded['added']);
        $this->assertSame(['LABEL', 'ID'], $pkAdded['columns']);
        $pkPresent = WatchTableHelper::ensurePrimaryKeyColumns($fields, ['ID', 'LABEL']);
        $this->assertFalse($pkPresent['added']);
    }

    public function testSchemaObjectDdl(): void
    {
        // Domain CREATE with CHECK auto-prefixing VALUE (regression fix for stristr === null bug)
        $domSql = SchemaObjectDdl::createDomain([
            'name' => 'D_POS_INT',
            'type' => 'INTEGER',
            'default' => '1',
            'notnull' => 'yes',
            'check' => '> 0',
            'collate' => '',
        ], 3);
        $this->assertSame('CREATE DOMAIN "D_POS_INT" AS INTEGER DEFAULT 1 NOT NULL CHECK (VALUE > 0)', $domSql);

        // Domain CREATE preserving explicit VALUE clause and valid COLLATE
        $domStr = SchemaObjectDdl::createDomain([
            'name' => 'D_CODE',
            'type' => 'VARCHAR',
            'size' => 10,
            'charset' => 'UTF8',
            'collate' => 'UNICODE_CI',
            'default' => '',
            'notnull' => '',
            'check' => 'VALUE IN (\'A\', \'B\')',
        ], 3);
        $this->assertSame("CREATE DOMAIN \"D_CODE\" AS VARCHAR (10) CHARACTER SET UTF8 CHECK (VALUE IN ('A', 'B')) COLLATE UNICODE_CI", $domStr);

        // Domain ALTER: dropping check must NOT emit invalid "ADD CHECK " (regression fix)
        $alterStmts = SchemaObjectDdl::alterDomainStatements(
            ['name' => 'D_OLD', 'type' => 'INTEGER', 'default' => '0', 'check' => '(VALUE > 0)'],
            ['name' => 'D_NEW', 'type' => 'BIGINT', 'default' => '', 'check' => ''],
            3
        );
        $this->assertSame([
            'ALTER DOMAIN "D_OLD" TO "D_NEW"',
            'ALTER DOMAIN "D_NEW" TYPE BIGINT',
            'ALTER DOMAIN "D_NEW" DROP DEFAULT',
            'ALTER DOMAIN "D_NEW" DROP CONSTRAINT',
        ], $alterStmts);
        $this->assertSame('DROP DOMAIN "D_NEW"', SchemaObjectDdl::dropDomain('D_NEW', 3));

        // Index DDL with validated columns & direction
        $idxBuilt = SchemaObjectDdl::createIndex('IDX_NAME', 'USERS', ['name', 'id'], ['ID', 'NAME'], 'desc', true, 3);
        $this->assertNull($idxBuilt['error']);
        $this->assertSame('CREATE UNIQUE DESC INDEX "IDX_NAME" ON "USERS" ("NAME", "ID")', $idxBuilt['sql']);
        $idxBad = SchemaObjectDdl::createIndex('IDX_BAD', 'USERS', ['NONEXISTENT'], ['ID', 'NAME'], 'ASC', false, 3);
        $this->assertNull($idxBad['sql']);
        $this->assertSame('Invalid index column', $idxBad['error']);
        $this->assertSame('ALTER INDEX "IDX_NAME" INACTIVE', SchemaObjectDdl::alterIndexState('IDX_NAME', 'INACTIVE', 3));
        $this->assertSame('DROP INDEX "IDX_NAME"', SchemaObjectDdl::dropIndex('IDX_NAME', 3));

        // Exception & Generator DDL
        $this->assertSame("CREATE EXCEPTION \"E_FAIL\" 'Can''t save'", SchemaObjectDdl::createException('E_FAIL', "Can't save", 3));
        $this->assertSame("ALTER EXCEPTION \"E_FAIL\" 'Updated'", SchemaObjectDdl::alterException('E_FAIL', 'Updated', 3));
        $this->assertSame('DROP EXCEPTION "E_FAIL"', SchemaObjectDdl::dropException('E_FAIL', 3));
        $this->assertSame(['CREATE GENERATOR "GEN_ID"', 'SET GENERATOR "GEN_ID" TO 100'], SchemaObjectDdl::createGenerator('GEN_ID', 100, 3));
        $this->assertSame('DROP GENERATOR "GEN_ID"', SchemaObjectDdl::dropGenerator('GEN_ID', 3));

        // Role DDL
        $this->assertSame('CREATE ROLE "APP_READER"', SchemaObjectDdl::createRole('app_reader', 3));
        $this->assertSame('DROP ROLE "APP_READER"', SchemaObjectDdl::dropRole('APP_READER', 3));
        $this->assertSame('GRANT "APP_READER" TO PUBLIC', SchemaObjectDdl::grantRole('APP_READER', 'public', 3));
        $this->assertSame('GRANT "APP_READER" TO "ALICE"', SchemaObjectDdl::grantRole('APP_READER', 'alice', 3));
        $this->assertSame('REVOKE "APP_READER" FROM PUBLIC', SchemaObjectDdl::revokeRole('APP_READER', 'PUBLIC', 3));

        // View DDL & view name extraction
        $this->assertSame('V_ACTIVE', SchemaObjectDdl::extractViewName("  CREATE OR ALTER VIEW V_ACTIVE(ID) AS SELECT ID FROM T WHERE NAME LIKE '%a%'"));
        $this->assertSame('V_QUOTED', SchemaObjectDdl::extractViewName('RECREATE VIEW "V_QUOTED" AS SELECT 1 FROM RDB$DATABASE'));
        $this->assertSame("CREATE VIEW V AS SELECT 1\nWITH CHECK OPTION", SchemaObjectDdl::buildCreateView('CREATE VIEW V AS SELECT 1', true));
        $this->assertSame('DROP VIEW "V_ACTIVE"', SchemaObjectDdl::dropView('V_ACTIVE', 3));

        // Trigger DDL & RDB$TRIGGER_TYPE bitmask decoding
        $trgSql = SchemaObjectDdl::buildCreateTriggerScript([
            'name' => 'TRG_AUDIT',
            'table' => 'USERS',
            'status' => 'Active',
            'phase' => 'after',
            'type' => ['insert', 'update', 'invalid'],
            'pos' => 5,
            'source' => 'BEGIN END',
        ], 3);
        $this->assertStringContainsString('CREATE TRIGGER "TRG_AUDIT" FOR "USERS" Active after insert OR update POSITION 5 AS', $trgSql);
        $modTrgSql = SchemaObjectDdl::buildModifyTriggerScript('TRG_AUDIT', [
            'name' => 'TRG_AUDIT',
            'table' => 'USERS',
            'status' => 'Inactive',
            'phase' => 'before',
            'type' => ['delete'],
            'pos' => 0,
            'source' => 'BEGIN END',
        ], 3);
        $this->assertStringStartsWith("DROP TRIGGER \"TRG_AUDIT\";\nSET TERM !! ;\n", $modTrgSql);
        $this->assertSame('DROP TRIGGER "TRG_AUDIT"', SchemaObjectDdl::dropTrigger('TRG_AUDIT', 3));
        $this->assertSame('Active', SchemaObjectDdl::decodeTriggerStatus(0));
        $this->assertSame('Inactive', SchemaObjectDdl::decodeTriggerStatus(1));
        $this->assertSame('before', SchemaObjectDdl::decodeTriggerPhase(1));
        $this->assertSame('after', SchemaObjectDdl::decodeTriggerPhase(2));
        $this->assertSame(['insert'], SchemaObjectDdl::decodeTriggerEvents(1));
        $this->assertSame(['insert', 'update'], SchemaObjectDdl::decodeTriggerEvents(17));
        $this->assertSame(['insert', 'update', 'delete'], SchemaObjectDdl::decodeTriggerEvents(113));

        // Stored Procedure & UDF DDL helpers
        $this->assertSame('SP_CALC', SchemaObjectDdl::extractProcedureName('  CREATE OR ALTER PROCEDURE SP_CALC(X INTEGER) AS BEGIN END'));
        $this->assertSame('SP_Q', SchemaObjectDdl::extractProcedureName('RECREATE PROCEDURE "SP_Q" AS BEGIN END'));
        $this->assertSame("SET TERM !! ;\nCREATE PROCEDURE P AS BEGIN END\nSET TERM ; !!\n", SchemaObjectDdl::buildProcedureScript('CREATE PROCEDURE P AS BEGIN END'));
        $this->assertSame('', SchemaObjectDdl::buildProcedureScript('   '));
        $this->assertSame('DROP PROCEDURE "SP_CALC"', SchemaObjectDdl::dropProcedure('SP_CALC', 3));
        $modProc = SchemaObjectDdl::buildModifyProcedureSource([
            'name' => 'SP_CALC',
            'in' => [['name' => 'A', 'type' => 'INTEGER']],
            'out' => [['name' => 'RES', 'type' => 'VARCHAR', 'size' => 20]],
            'source' => 'BEGIN RES = A; SUSPEND; END',
        ]);
        $this->assertSame("ALTER PROCEDURE SP_CALC (A INTEGER)\nRETURNS (RES VARCHAR (20))\nAS\nBEGIN RES = A; SUSPEND; END !!", $modProc);
        $this->assertSame('DROP EXTERNAL FUNCTION "MY_UDF"', SchemaObjectDdl::dropUdf('MY_UDF', 3));
        $this->assertSame('(10,2)', SchemaObjectDdl::formatUdfTypeSize(16, null, 10, -2));
        $this->assertSame('(80)', SchemaObjectDdl::formatUdfTypeSize(37, 80, null, null));
        $this->assertSame('', SchemaObjectDdl::formatUdfTypeSize(8, 4, null, null));
    }

    public function testSystemTableHelper(): void
    {
        // Regression check for RDB$CHARACTER_SETS column & index typo fixes
        $blobs = SystemTableHelper::textBlobDefinitions();
        $this->assertSame(['RDB$DESCRIPTION'], $blobs['RDB$CHARACTER_SETS']['columns']);
        $this->assertSame(['RDB$CHARACTER_SET_NAME'], $blobs['RDB$CHARACTER_SETS']['indices']);

        // System table SELECT query with filter value, NULL filter, BLOB filter, and ORDER BY
        $q1 = SystemTableHelper::buildSelectQuery(
            'RDB$RELATIONS',
            ['RDB$RELATION_NAME', 'RDB$DESCRIPTION'],
            false,
            'RDB$RELATION_NAME',
            'USERS',
            ['RDB$RELATION_NAME' => 'VARCHAR', 'RDB$DESCRIPTION' => 'BLOB'],
            'RDB$RELATION_NAME',
            'desc'
        );
        $this->assertSame(
            "SELECT * FROM RDB\$RELATIONS WHERE RDB\$RELATION_NAME NOT LIKE 'RDB\$%' AND RDB\$RELATION_NAME NOT LIKE 'TMP\$%' AND RDB\$RELATION_NAME=? ORDER BY RDB\$RELATION_NAME DESC",
            $q1['sql']
        );
        $this->assertSame(['USERS'], $q1['params']);

        $qBlob = SystemTableHelper::buildSelectQuery(
            'RDB$RELATIONS',
            ['RDB$RELATION_NAME', 'RDB$DESCRIPTION'],
            true,
            'RDB$DESCRIPTION',
            'BLOB',
            ['RDB$RELATION_NAME' => 'VARCHAR', 'RDB$DESCRIPTION' => 'BLOB'],
            '',
            'ASC'
        );
        $this->assertSame('SELECT * FROM RDB$RELATIONS WHERE RDB$DESCRIPTION IS NOT NULL', $qBlob['sql']);
        $this->assertSame([], $qBlob['params']);

        // Escaped BLOB WHERE clause
        $this->assertSame(
            "WHERE RDB\$PROCEDURE_NAME='SP_O''NEIL' AND RDB\$PARAMETER_NAME='P1'",
            SystemTableHelper::buildBlobWhereClause(
                ['RDB$PROCEDURE_NAME', 'RDB$PARAMETER_NAME'],
                ['RDB$PROCEDURE_NAME' => "SP_O'NEIL", 'RDB$PARAMETER_NAME' => 'P1']
            )
        );

        // Scalar edit value normalization (preserves '0', handles empty string safely without strlen(null))
        $this->assertSame('0', SystemTableHelper::normalizeScalarEditValue('0', 'VARCHAR', false));
        $this->assertSame('0', SystemTableHelper::normalizeScalarEditValue('0', 'INTEGER', false));
        $this->assertNull(SystemTableHelper::normalizeScalarEditValue('', 'VARCHAR', false));
        $this->assertSame('', SystemTableHelper::normalizeScalarEditValue('', 'VARCHAR', true));
        $this->assertNull(SystemTableHelper::normalizeScalarEditValue('', 'INTEGER', false));
        $this->assertNull(SystemTableHelper::normalizeScalarEditValue(null, 'INTEGER', false));
    }

    public function testTableAlterDdlAndAdminServiceHelper(): void
    {
        // TableAlterDdl: reserved words & CREATE TABLE with composite PRIMARY KEY
        $cols = [
            ['name' => 'ID', 'type' => 'INTEGER', 'notnull' => 'on', 'primary' => 'on'],
            ['name' => 'LABEL', 'type' => 'VARCHAR', 'size' => 50],
        ];
        $this->assertSame([], TableAlterDdl::findReservedColumnNames($cols, ['SELECT', 'FROM']));
        $this->assertSame(['SELECT'], TableAlterDdl::findReservedColumnNames([['name' => 'select']], ['SELECT']));

        $created = TableAlterDdl::buildCreateTable('ITEMS', $cols, 3);
        $this->assertNull($created['error']);
        $this->assertStringContainsString('CREATE TABLE "ITEMS"', $created['sql']);
        $this->assertStringContainsString('PRIMARY KEY', $created['sql']);
        $this->assertStringContainsString('"ID"', $created['sql']);

        // ADD COLUMN & DROP COLUMN / DROP TABLE
        $addSql = TableAlterDdl::buildAddColumn('ITEMS', ['name' => 'EXTRA_COL', 'type' => 'VARCHAR', 'size' => 20], 3);
        $this->assertNotNull($addSql);
        $this->assertStringContainsString('ALTER TABLE "ITEMS" ADD', $addSql);
        $this->assertStringContainsString('"EXTRA_COL"', $addSql);

        $this->assertSame('ALTER TABLE "ITEMS" DROP "EXTRA_COL"', TableAlterDdl::buildDropColumnOrTable('ITEMS', 'EXTRA_COL', 3, 3));
        $this->assertSame('DROP TABLE "ITEMS"', TableAlterDdl::buildDropColumnOrTable('ITEMS', 'ID', 1, 3));

        // MODIFY COLUMN (type change + drop unique + add FK + position + rename)
        $mod = TableAlterDdl::buildModifyColumn(
            'ITEMS',
            'LABEL',
            ['name' => 'LABEL', 'type' => 'VARCHAR', 'size' => 50, 'unique' => 'UQ_LABEL'],
            ['name' => 'LABEL', 'type' => 'VARCHAR', 'size' => 100, 'uq_del' => true, 'fk_del' => false, 'fk_table' => 'CATS', 'fk_column' => 'ID', 'on_delete' => 'CASCADE'],
            ['tb_modcol_pos' => '2', 'cd_def_namemod' => 'TITLE'],
            ['SELECT'],
            3
        );
        $this->assertNull($mod['reservedRename']);
        $this->assertStringContainsString('ALTER "LABEL" TYPE VARCHAR (100)', $mod['sql']);
        $this->assertStringContainsString('DROP CONSTRAINT "UQ_LABEL"', $mod['sql']);
        $this->assertStringContainsString('FOREIGN KEY ("LABEL") REFERENCES "CATS" ("ID")  ON DELETE CASCADE', $mod['sql']);
        $this->assertStringContainsString('ALTER "LABEL" POSITION 2', $mod['sql']);
        $this->assertStringContainsString('ALTER "LABEL" TO "TITLE"', $mod['sql']);

        // AdminServiceHelper: backup path traversal protection, db path, flags, lock_print parsing
        $this->assertSame('/var/backups' . DIRECTORY_SEPARATOR . 'app.fbk', AdminServiceHelper::backupFilename('../../etc/app.fbk', '/var/backups/'));
        $this->assertSame('plain.fbk', AdminServiceHelper::backupFilename('plain.fbk', ''));
        $this->assertSame('firebird:/data/test.fdb', AdminServiceHelper::databasePath('firebird', '/data/test.fdb'));
        $this->assertSame('/data/test.fdb', AdminServiceHelper::databasePath('', '/data/test.fdb'));

        $this->assertSame(5, AdminServiceHelper::computeBackupFlags(['a' => true, 'b' => false, 'c' => true], ['a' => 1, 'b' => 2, 'c' => 4]));
        $this->assertSame(9, AdminServiceHelper::computeRestoreFlags(['a' => true, 'overwrite' => true], ['a' => 1], 8, 16));
        $this->assertSame(17, AdminServiceHelper::computeRestoreFlags(['a' => true, 'overwrite' => false], ['a' => 1], 8, 16));

        $headerHtml = AdminServiceHelper::parseLockHeader(['LOCK_HEADER BLOCK', 'Version: 145 <ok>', 'Size: 1048576', '', 'Ignored']);
        $this->assertSame("Version: 145 &lt;ok&gt;<br>\nSize: 1048576<br>\n", $headerHtml);

        $stats = AdminServiceHelper::parseLockStats(['Acquires, Blks', '10 20', 'sep', '5 10']);
        $this->assertNotNull($stats);
        $this->assertSame(['Acquires', 'Blks'], $stats['names']);
        $this->assertSame(['10', '20'], $stats['last']);
        $this->assertSame(['5', '10'], $stats['avg']);
        $this->assertNull(AdminServiceHelper::parseLockStats(['short']));
    }

    public function testCsvImportPlannerAndSqlResultFormatter(): void
    {
        // CsvImportPlanner aligns blobIndices & nullableIndices after skipping binary BLOBs and computed columns
        $fields = [
            ['name' => 'ID', 'type' => 'INTEGER', 'notnull' => 'Yes'],
            ['name' => 'FULL_NAME', 'type' => 'VARCHAR', 'comp' => 'Yes'],
            ['name' => 'PHOTO', 'type' => 'BLOB', 'stype' => 0],
            ['name' => 'LABEL', 'type' => 'VARCHAR'],
            ['name' => 'NOTES', 'type' => 'BLOB', 'stype' => 1],
        ];
        $plan = CsvImportPlanner::buildPlan('ITEMS', $fields, true, 3);
        $this->assertNotNull($plan);
        $this->assertSame('INSERT INTO "ITEMS"("ID", "LABEL", "NOTES") VALUES (?, ?, ?)', $plan['sql']);
        $this->assertSame(3, $plan['columnCount']);
        $this->assertSame([2], $plan['blobIndices']);
        $this->assertSame([1, 2], $plan['nullableIndices']);

        // prepareRow coerces empty nullable cells to null, preserves '0', and skips blank lines
        $this->assertSame(['1', null, '0'], CsvImportPlanner::prepareRow(['1', '', '0'], 3, [1, 2]));
        $this->assertNull(CsvImportPlanner::prepareRow([''], 3, [1, 2]));
        $this->assertNull(CsvImportPlanner::prepareRow([null], 3, [1, 2]));

        // SqlResultFormatter renders escaped headers, NULL, binary BLOB, and text BLOB cells
        $html = SqlResultFormatter::renderTable(
            [[
                'ID' => 1,
                'TEXT' => ['__blob_text' => '<hello>'],
                'BIN' => ['__is_binary_blob' => true],
                'OPT' => null,
            ]],
            [
                ['type' => 'INTEGER'],
                ['type' => 'BLOB'],
                ['type' => 'BLOB'],
                ['type' => 'VARCHAR'],
            ],
            0
        );
        $this->assertStringContainsString('id="resulttable_0"', $html);
        $this->assertStringContainsString('&lt;hello&gt;', $html);
        $this->assertStringContainsString('<i>BLOB</i>', $html);
        $this->assertStringContainsString('<i>NULL</i>', $html);
        $this->assertSame('', SqlResultFormatter::renderTable([], [], 0));

        // Circular SQL history buffer pointer & max-line persistence
        $this->assertSame(1, SqlResultFormatter::advancePointer(0, 'next', 5));
        $this->assertSame(0, SqlResultFormatter::advancePointer(4, 'next', 5));
        $this->assertSame(4, SqlResultFormatter::advancePointer(0, 'prev', 5));
        $this->assertTrue(SqlResultFormatter::shouldPersistScript("SELECT 1\nFROM RDB\$DATABASE", 10));
        $this->assertFalse(SqlResultFormatter::shouldPersistScript("a\nb\nc\nd", 2));
        $this->assertTrue(SqlResultFormatter::shouldPersistScript("a\nb\nc\nd", 0));

        // RedirectValidator preserves safe relative .php#fragment targets (e.g. sql_export -> data.php#dt_export)
        $this->assertSame('data.php#dt_export', RedirectValidator::safeTarget('data.php#dt_export'));
        $this->assertSame('database.php', RedirectValidator::safeTarget('data.php#bad space'));
    }

    public function testDatabaseDdlAndWatchTableNavigation(): void
    {
        // parseLoginAttempt preserves masked password and clamps cache < 10
        $login = DatabaseDdl::parseLoginAttempt(
            ['password' => 'secret123'],
            [
                'db_login_database' => '/db/test.fdb',
                'db_login_user' => 'sysdba',
                'db_login_host' => 'localhost',
                'db_login_password' => '*********',
                'db_login_cache' => '3',
                'db_login_dialect' => '3',
            ]
        );
        $this->assertSame('SYSDBA', $login['user']);
        $this->assertSame('secret123', $login['password']);
        $this->assertSame(10, $login['cache']);

        // buildCreateDatabase validates control chars & builds CREATE DATABASE SQL
        $dbBuilt = DatabaseDdl::buildCreateDatabase('/db/new.fdb', 'localhost', 'SYSDBA', "p'w", 8192, 'UTF8', [4096, 8192], ['UTF8', 'NONE']);
        $this->assertNull($dbBuilt['error']);
        $this->assertSame(
            "CREATE DATABASE 'localhost:/db/new.fdb' USER 'SYSDBA' PASSWORD 'p''w' PAGE_SIZE = 8192 DEFAULT CHARACTER SET UTF8;",
            $dbBuilt['sql']
        );
        $dbBad = DatabaseDdl::buildCreateDatabase("/db/bad;drop.fdb", '', 'SYSDBA', 'pw', 4096, 'NONE', [4096], ['NONE']);
        $this->assertNull($dbBad['sql']);
        $this->assertNotNull($dbBad['error']);

        // discoverDatabaseFiles filters dot-entries and subdirectories
        $tmpDir = sys_get_temp_dir() . '/fbwa_dbscan_' . bin2hex(random_bytes(4));
        mkdir($tmpDir . '/subdir', 0700, true);
        file_put_contents($tmpDir . '/b.fdb', '');
        file_put_contents($tmpDir . '/a.fdb', '');
        try {
            $found = DatabaseDdl::discoverDatabaseFiles([], [$tmpDir, $tmpDir . '/does_not_exist']);
            $this->assertSame([$tmpDir . '/a.fdb', $tmpDir . '/b.fdb'], $found['files']);
            $this->assertSame([$tmpDir . '/does_not_exist'], $found['unreadableDirs']);
        } finally {
            @unlink($tmpDir . '/a.fdb');
            @unlink($tmpDir . '/b.fdb');
            @rmdir($tmpDir . '/subdir');
            @rmdir($tmpDir);
        }

        // WatchTableHelper navigation & sort toggling
        $this->assertSame(1, WatchTableHelper::applyNavigation(21, 10, 'start'));
        $this->assertSame(11, WatchTableHelper::applyNavigation(21, 10, 'prev'));
        $this->assertSame(1, WatchTableHelper::applyNavigation(5, 10, 'prev'));
        $this->assertSame(31, WatchTableHelper::applyNavigation(21, 10, 'next'));
        $this->assertSame(41, WatchTableHelper::applyNavigation(1, 10, '41'));

        $s1 = WatchTableHelper::toggleSort('', 'ASC', 'ID', ['ID', 'LABEL'], 21);
        $this->assertSame(['order' => 'ID', 'direction' => 'ASC', 'start' => 1, 'changed' => true], $s1);
        $s2 = WatchTableHelper::toggleSort('ID', 'ASC', 'ID', ['ID', 'LABEL'], 1);
        $this->assertSame(['order' => 'ID', 'direction' => 'DESC', 'start' => 1, 'changed' => true], $s2);
        $sBad = WatchTableHelper::toggleSort('ID', 'ASC', 'NOPE', ['ID', 'LABEL'], 11);
        $this->assertFalse($sBad['changed']);
        $this->assertSame(11, $sBad['start']);
    }

    public function testIndexHelperAndUserHelper(): void
    {
        // IndexHelper::parseIndexRows handles Firebird CHAR padding and UFLAG=0 (non-unique) vs 1 (unique)
        $parsed = IndexHelper::parseIndexRows([
            ['INAME' => 'IDX_MULTI   ', 'RNAME' => 'ITEMS   ', 'UFLAG' => 0, 'IFLAG' => 0, 'ITYPE' => 0, 'FNAME' => 'COL_A ', 'POS' => 0],
            ['INAME' => 'IDX_MULTI   ', 'RNAME' => 'ITEMS   ', 'UFLAG' => 0, 'IFLAG' => 0, 'ITYPE' => 0, 'FNAME' => 'COL_B ', 'POS' => 1],
            ['INAME' => 'IDX_UNIQ    ', 'RNAME' => 'ITEMS   ', 'UFLAG' => 1, 'IFLAG' => 1, 'ITYPE' => 1, 'FNAME' => 'CODE  ', 'POS' => 0],
        ]);
        $this->assertArrayHasKey('IDX_MULTI', $parsed);
        $this->assertFalse($parsed['IDX_MULTI']['uniq']);
        $this->assertTrue($parsed['IDX_MULTI']['active']);
        $this->assertSame('ASC', $parsed['IDX_MULTI']['dir']);
        $this->assertSame([0 => 'COL_A', 1 => 'COL_B'], $parsed['IDX_MULTI']['seg']);

        $this->assertArrayHasKey('IDX_UNIQ', $parsed);
        $this->assertTrue($parsed['IDX_UNIQ']['uniq']);
        $this->assertFalse($parsed['IDX_UNIQ']['active']);
        $this->assertSame('DESC', $parsed['IDX_UNIQ']['dir']);

        // Sort order sanitization and toggling
        $this->assertSame('name', IndexHelper::sanitizeSortOrder('invalid'));
        $this->assertSame(['order' => 'name', 'dir' => 'DESC'], IndexHelper::toggleSortOrder('name', 'ASC', 'name'));
        $this->assertSame(['order' => 'table', 'dir' => 'ASC'], IndexHelper::toggleSortOrder('name', 'DESC', 'table'));

        // Segment normalization & modification detection
        $this->assertSame(['COL_A', 'COL_B'], IndexHelper::normalizeSegments(' col_a , col_b , '));
        $this->assertFalse(IndexHelper::isModified('IDX_MULTI', $parsed['IDX_MULTI'], [
            'name' => 'idx_multi',
            'table' => 'ITEMS',
            'dir' => 'ASC',
            'uniq' => false,
            'active' => true,
            'segs' => 'col_a, col_b',
        ]));
        $this->assertTrue(IndexHelper::isModified('IDX_MULTI', $parsed['IDX_MULTI'], [
            'name' => 'IDX_MULTI',
            'table' => 'ITEMS',
            'dir' => 'ASC',
            'uniq' => true,
            'active' => true,
            'segs' => 'COL_A,COL_B',
        ]));

        // Escaped index table rendering
        $idxHtml = IndexHelper::renderIndexTable(
            $parsed,
            'name',
            'ASC',
            '/accessories?idxorder=1&order=name',
            '/accessories?idxorder=1&order=table',
            ['Name' => 'Name', 'Table' => 'Table', 'Active' => 'Active', 'Unique' => 'Unique', 'Sort' => 'Sort', 'Columns' => 'Columns', 'Yes' => 'Yes', 'No' => 'No']
        );
        $this->assertStringContainsString('*&nbsp;Name', $idxHtml);
        $this->assertStringContainsString('COL_A,&nbsp;COL_B', $idxHtml);
        $this->assertStringContainsString('href="/accessories?idxorder=1&amp;order=table"', $idxHtml);
        $this->assertStringNotContainsString('&amp;amp;', $idxHtml);

        // UserHelper parsing, validation, normalization & escaped form rendering
        $udata = UserHelper::parsePostedUserData([
            'def_user_name' => ' alice ',
            'def_user_pw' => 'secret',
            'def_user_pwa' => 'secret',
            'def_user_fname' => ' Ada ',
            'def_user_mname' => '',
            'def_user_lname' => ' <Lovelace> ',
        ]);
        $this->assertSame('alice', $udata['uname']);
        $this->assertSame('<Lovelace>', $udata['lname']);
        $this->assertNull(UserHelper::validateCreateUser($udata, []));
        $this->assertNotNull(UserHelper::validateCreateUser(['uname' => '', 'password' => 'x', 'pw_repeat' => 'x'], ['UN_REQUIRED' => 'Need user']));
        $this->assertNotNull(UserHelper::validateModifyUser(['password' => 'new', 'pw_repeat' => 'diff'], ['PW_WRONG_REPEAT' => 'Mismatch']));
        $this->assertNull(UserHelper::validateModifyUser(['password' => '', 'pw_repeat' => ''], []));

        $normalizedUsers = UserHelper::normalizeUsersInfo([
            ['user_name' => 'SYSDBA ', 'first_name' => 'Sql', 'middle_name' => '', 'last_name' => 'Admin'],
            'invalid-row',
        ]);
        $this->assertSame(['FIRST_NAME' => 'Sql', 'MIDDLE_NAME' => '', 'LAST_NAME' => 'Admin'], $normalizedUsers['SYSDBA']);

        $userFormHtml = UserHelper::renderUserDefinitionForm($udata, 'Modify <alice>', ['UName' => 'User'], true);
        $this->assertStringContainsString('readonly="readonly"', $userFormHtml);
        $this->assertStringContainsString('&lt;Lovelace&gt;', $userFormHtml);
        $this->assertStringContainsString('Modify &lt;alice&gt;', $userFormHtml);
    }
}
