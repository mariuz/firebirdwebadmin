import { test, expect } from '@playwright/test';

test('has title', async ({ page }) => {
  await page.goto('/');

  // Expect a title "to contain" a substring.
  await expect(page).toHaveTitle(/Firebird Web Admin \/ Database/);
});

test('login form is visible', async ({ page }) => {
    await page.goto('/');

    // Expect the login form to be visible
    await expect(page.locator('form[name="db_login_form"]')).toBeVisible();
    await expect(page.getByLabel('Username')).toBeVisible();
    await expect(page.getByLabel('Password')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Login' })).toBeVisible();
});

test('footer is visible', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('footer.footer')).toBeVisible();
    await expect(page.locator('footer.footer').getByRole('link', { name: 'FirebirdWebAdmin' })).toBeVisible();
});

test('login, SET TERM execution, SQL text BLOB display, and export ignore BLOB option', async ({ page }) => {
    await page.goto('/');

    await page.locator('input[name="db_login_password"]').fill('test');
    await page.getByRole('button', { name: 'Login' }).click();

    await expect(page.locator('body')).toContainText('You have been successfully logged in!');

    // Navigate to SQL page, open Show Output panel, and test SET TERM !! ; EXECUTE BLOCK (Issue #21)
    await page.goto('/sql.php');
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.evaluate(() => {
        const script = "SET TERM !! ;\nEXECUTE BLOCK AS\nBEGIN\n-- test block\nEND!!\nSET TERM ; !!";
        if (window.editor) {
            window.editor.setValue(script);
            window.editor.save();
        } else {
            document.getElementById('sql_script').value = script;
        }
    });
    await page.locator('input[name="sql_run"]').click();
    await expect(page.locator('body')).not.toContainText('Dynamic SQL Error');
    await expect(page.locator('body')).not.toContainText('Token unknown');

    // Test SELECT MON$SQL_TEXT FROM MON$STATEMENTS displays text BLOB content instead of "BLOB" (Issue #19)
    await page.evaluate(() => {
        const script = "SELECT MON$SQL_TEXT FROM MON$STATEMENTS;";
        if (window.editor) {
            window.editor.setValue(script);
            window.editor.save();
        } else {
            document.getElementById('sql_script').value = script;
        }
    });
    await page.locator('input[name="sql_run"]').click();
    await expect(page.locator('#resulttable_0')).toBeVisible();
    await expect(page.locator('#resulttable_0')).toContainText('SELECT MON$SQL_TEXT FROM MON$STATEMENTS');

    // Navigate to Data page, open Export Data panel, and verify ignore BLOB fields checkbox exists (Issue #12)
    await page.goto('/data.php');
    await page.goto('/toggle_fold_panel.php?p=2&d=open');
    await expect(page.locator('input[name="dt_export_ignore_blobs"]')).toBeVisible();

    // Verify Logout terminates the session
    await page.locator('.navbar-right .dropdown-toggle').click();
    await page.locator('.navbar-right .dropdown-menu a[href*="logout.php"]').click();
    await expect(page.locator('form[name="db_login_form"]')).toBeVisible();
    await expect(page.locator('.navbar-right .dropdown-toggle')).toHaveCount(0);
});

test('security headers, template guards, and CSRF protection are enforced', async ({ page, request }) => {
    // Static landing page receives Apache baseline security headers
    const staticResponse = await request.get('/');
    expect(staticResponse.headers()['x-content-type-options']).toBe('nosniff');
    expect(staticResponse.headers()['x-frame-options']).toBe('SAMEORIGIN');

    // Dynamic PHP pages emit full security headers including strict nonce-based CSP
    const response = await page.goto('/database.php');
    expect(response).not.toBeNull();
    const headers = response.headers();
    expect(headers['x-content-type-options']).toBe('nosniff');
    expect(headers['x-frame-options']).toBe('SAMEORIGIN');
    const csp = headers['content-security-policy'];
    expect(csp).toContain("default-src 'self'");
    expect(csp).toContain("object-src 'none'");
    expect(csp).toMatch(/script-src 'self' 'nonce-[A-Za-z0-9+/=]+';/);
    expect(csp).not.toMatch(/script-src[^;]*'unsafe-inline'/);
    expect(csp).not.toContain('https://');

    // Bundled self-hosted frontend assets are served locally with HTTP 200
    for (const asset of [
        '/assets/lib/bootstrap/css/bootstrap.min.css',
        '/assets/lib/jquery/jquery-3.7.1.min.js',
        '/assets/lib/codemirror/codemirror.min.js',
    ]) {
        const assetRes = await request.get(asset);
        expect(assetRes.status()).toBe(200);
    }

    // Internal files and templates must be blocked from direct HTTP access
    const blockedDebug = await request.get('/inc/display_variable.php');
    expect(blockedDebug.status()).toBe(403);

    const blockedPanel = await request.get('/panels/db_login.php');
    expect(blockedPanel.status()).toBe(403);

    // XHR RPC server rejects GET and missing CSRF token on POST
    const blockedXhrGet = await request.get('/inc/xml_http_request_server.php?f=sql_buffer&p0=0');
    expect(blockedXhrGet.status()).toBe(405);

    const blockedXhrPost = await request.post('/inc/xml_http_request_server.php', {
        form: { f: 'sql_buffer', p0: '0' },
    });
    expect(blockedXhrPost.status()).toBe(403);

    // State-changing POST without CSRF token is rejected
    const blockedPost = await request.post('/database.php', {
        form: { db_login_doit: 'Login', db_login_user: 'SYSDBA', db_login_password: 'test' },
    });
    expect(blockedPost.status()).toBe(403);
});
