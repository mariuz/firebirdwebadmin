<?php

use FirebirdWebAdmin\AppFactory;
use FirebirdWebAdmin\Core\CustomizationCookie;
use FirebirdWebAdmin\Core\LanguageRegistry;
use FirebirdWebAdmin\Database\Charset;
use FirebirdWebAdmin\Database\CsvSanitizer;
use FirebirdWebAdmin\Database\DdlBuilder;
use FirebirdWebAdmin\Database\SqlSplitter;
use FirebirdWebAdmin\Security\Csp;
use FirebirdWebAdmin\Security\Csrf;
use FirebirdWebAdmin\Security\Identifiers;
use FirebirdWebAdmin\Security\PathPolicy;
use FirebirdWebAdmin\Security\SqlGuard;
use FirebirdWebAdmin\Security\WhereParser;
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
    }
}
