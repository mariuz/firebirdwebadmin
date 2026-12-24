import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '@playwright/test';

async function captureScreenshot(page, testInfo, name, options = {}) {
    const dir = path.join('test-results', 'screenshots', testInfo.project.name);
    fs.mkdirSync(dir, { recursive: true });
    const filePath = path.join(dir, `${name}.png`);
    const buffer = await page.screenshot({ path: filePath, fullPage: true, ...options });
    await testInfo.attach(name, { body: buffer, contentType: 'image/png' });
}

test('has title and Bootstrap 5 navigation', async ({ page }) => {
    await page.goto('/database.php');
    await expect(page).toHaveTitle(/Firebird Web Admin \/ Database/);
    await expect(page.locator('nav.navbar')).toBeVisible();
    await expect(page.locator('nav.navbar .navbar-brand')).toContainText('FirebirdWebAdmin');
});

test('login form, footer, and Bootstrap 5 settings modal work cleanly', async ({ page }, testInfo) => {
    const pageErrors = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));

    await page.goto('/database.php');

    await expect(page.locator('form[name="db_login_form"]')).toBeVisible();
    await expect(page.getByLabel('Username')).toBeVisible();
    await expect(page.getByLabel('Password')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Login' })).toBeVisible();
    await expect(page.locator('footer.footer')).toBeVisible();
    await expect(page.locator('footer.footer').getByRole('link', { name: 'FirebirdWebAdmin' })).toBeVisible();

    await captureScreenshot(page, testInfo, '01-login');

    // Open and close the Bootstrap 5 User Settings modal (no jQuery)
    await page.locator('button[data-bs-target="#userSettings"]').click();
    await expect(page.locator('#userSettings')).toBeVisible();
    await expect(page.locator('#userSettings')).toHaveClass(/show/);
    await page.waitForFunction(() => {
        const el = document.getElementById('userSettings');
        return el && getComputedStyle(el).opacity === '1';
    });
    await captureScreenshot(page, testInfo, '02-settings-modal', { fullPage: false });

    await page.locator('#userSettings .btn-close').click();
    await expect(page.locator('#userSettings')).toBeHidden();

    // Reload once so the session cookie is present (settings modal hides form when $_COOKIE is empty)
    await page.reload();

    // Switch language via Bootstrap 5 User Settings modal -> Slim 4 SettingsController (POST /settings.php)
    await page.locator('button[data-bs-target="#userSettings"]').click();
    await expect(page.locator('#userSettings')).toBeVisible();
    await page.locator('#userSettings select[name="usr_cust_language"]').selectOption('German');
    await page.locator('#userSettings input[name="usr_cust_save"]').click();
    await expect(page).toHaveTitle(/Datenbank/);
    await expect(page.getByRole('button', { name: 'Anmelden' })).toBeVisible();

    // Switch back to English cleanly
    await page.locator('button[data-bs-target="#userSettings"]').click();
    await expect(page.locator('#userSettings')).toBeVisible();
    await page.locator('#userSettings select[name="usr_cust_language"]').selectOption('English');
    await page.locator('#userSettings input[name="usr_cust_save"]').click();
    await expect(page).toHaveTitle(/Database/);
    await expect(page.getByRole('button', { name: 'Login' })).toBeVisible();

    // Test live CSRF-protected POST AJAX RPC panel folding via Slim 4 RpcController (no reload)
    await page.locator('#p0 a[data-action="close-panel"]').first().click();
    await expect(page.locator('form[name="db_login_form"]')).toHaveCount(0);
    await expect(page.locator('#p0 a[href*="toggle_fold_panel.php?p=0&d=open"]').first()).toBeVisible();

    // Reopen panel via Slim 4 PanelController
    await page.locator('#p0 a[href*="toggle_fold_panel.php?p=0&d=open"]').first().click();
    await expect(page.locator('form[name="db_login_form"]')).toBeVisible();

    expect(pageErrors).toEqual([]);
});

test('end-to-end Firebird workflow across pages, SQL editor, export, and logout', async ({ page }, testInfo) => {
    const pageErrors = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));

    await page.goto('/database.php');

    await page.locator('input[name="db_login_password"]').fill('test');
    await page.getByRole('button', { name: 'Login' }).click();

    await expect(page.locator('body')).toContainText('You have been successfully logged in!');
    await captureScreenshot(page, testInfo, '03-database-connected');

    // Test live System Tables AJAX filter RPC (systable_filter_fields via Slim 4 RpcController) & live query rendering
    await page.goto('/toggle_fold_panel.php?p=3&d=open');
    await expect(page.locator('select[name="db_systable"]')).toBeVisible();
    await page.locator('select[name="db_systable"]').selectOption('RDB$RELATIONS');
    await expect(page.locator('#systable_field select[name="db_sysfield"]')).toBeVisible();
    await expect(page.locator('#systable_field select[name="db_sysfield"]')).toContainText('RDB$RELATION_NAME');
    await page.locator('input[name="db_sysdata"]').check();
    await page.locator('input[name="db_systable_select"]').click();
    await expect(page.locator('#systable')).toBeVisible();
    await expect(page.locator('#systable')).toContainText('RDB$DATABASE');

    // Verify Tables and Accessories pages render cleanly
    await page.goto('/tables.php');
    await expect(page).toHaveTitle(/Tables/);
    await captureScreenshot(page, testInfo, '04-tables');

    await page.goto('/accessories.php');
    await expect(page).toHaveTitle(/Accessories/);
    await captureScreenshot(page, testInfo, '05-accessories');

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

    // Test delegated Clear button (data-action="clear-sql-script") works under strict nonce CSP
    await page.locator('input[name="sql_clear"]').click();
    const clearedVal = await page.evaluate(() => (window.editor ? window.editor.getValue() : document.getElementById('sql_script').value));
    expect(clearedVal).toBe('');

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
    await captureScreenshot(page, testInfo, '06-sql-results');

    // Click Export from sql_output -> verify redirect to Data Export with query prefilled & ignore BLOB checkbox (Issue #12)
    await page.locator('input[name="sql_export_0"]').click();
    await expect(page.locator('textarea[name="dt_export_query"]')).toContainText('SELECT MON$SQL_TEXT FROM MON$STATEMENTS');
    await expect(page.locator('input[name="dt_export_ignore_blobs"]')).toBeVisible();
    await expect(page.locator('body')).not.toContainText('Non-canonical cast');
    await captureScreenshot(page, testInfo, '07-data-export');

    // Verify Users and Admin pages render cleanly
    await page.goto('/user.php');
    await expect(page).toHaveTitle(/Users/);
    await captureScreenshot(page, testInfo, '08-users');

    await page.goto('/admin.php');
    await expect(page).toHaveTitle(/Admin/);
    await captureScreenshot(page, testInfo, '09-admin');

    // Verify live Database Statistics (adm_dbstat -> Twig 3 iframe_content.html.twig)
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.locator('select[name="db_stat_option"]').selectOption({ label: 'header page' });
    await page.locator('input[name="db_stat_select"]').click();
    await expect(page.frameLocator('iframe[name="adm_dbstat_iframe"]').locator('pre')).toContainText('Database header page information');

    // Verify Bootstrap 5 user dropdown and Logout terminate the session
    await page.locator('.navbar-right .dropdown-toggle').click();
    await page.locator('.navbar-right .dropdown-menu a[href*="logout.php"]').click();
    await expect(page.locator('form[name="db_login_form"]')).toBeVisible();
    await expect(page.locator('.navbar-right .dropdown-toggle')).toHaveCount(0);

    expect(pageErrors).toEqual([]);
});

test('security headers, strict pure-self CSP, Bootstrap 5 assets, and CSRF protection are enforced', async ({ page, request }) => {
    // Slim 4 front-controller / and /health emit security headers
    const homeResponse = await request.get('/', { maxRedirects: 0 });
    expect(homeResponse.status()).toBe(302);
    expect(homeResponse.headers()['location']).toBe('database.php');
    expect(homeResponse.headers()['x-content-type-options']).toBe('nosniff');
    expect(homeResponse.headers()['x-frame-options']).toBe('SAMEORIGIN');

    const healthResponse = await request.get('/health');
    expect(healthResponse.status()).toBe(200);
    expect(healthResponse.headers()['x-content-type-options']).toBe('nosniff');
    const healthJson = await healthResponse.json();
    expect(healthJson.status).toBe('ok');

    // Dynamic PHP + Twig 3 pages emit full security headers including strict pure-self nonce-based CSP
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

    // Bundled self-hosted Bootstrap 5 & CodeMirror assets are served locally with HTTP 200
    for (const asset of [
        '/assets/lib/bootstrap/css/bootstrap.min.css',
        '/assets/lib/bootstrap/js/bootstrap.bundle.min.js',
        '/assets/lib/codemirror/codemirror.min.js',
    ]) {
        const assetRes = await request.get(asset);
        expect(assetRes.status()).toBe(200);
    }

    // Legacy jQuery asset has been completely removed
    const removedJquery = await request.get('/assets/lib/jquery/jquery-3.7.1.min.js');
    expect(removedJquery.status()).toBe(404);

    // Clean extensionless Slim 4 routes work alongside legacy .php URLs with full CSP & security headers
    for (const cleanRoute of ['/database', '/sql', '/tables', '/data', '/accessories', '/users', '/admin']) {
        const cleanRes = await request.get(cleanRoute);
        expect(cleanRes.status()).toBe(200);
        expect(cleanRes.headers()['x-content-type-options']).toBe('nosniff');
        expect(cleanRes.headers()['content-security-policy']).toMatch(/script-src 'self' 'nonce-[A-Za-z0-9+/=]+';/);
    }

    // Internal files, PSR-4 source, Twig templates, and legacy panels must be blocked from direct HTTP access
    for (const blockedPath of [
        '/inc/display_variable.php',
        '/panels/db_login.php',
        '/src/AppFactory.php',
        '/src/Pages/database.php',
        '/src/Pages/rpc_handlers.php',
        '/templates/layout.html.twig',
        '/templates/panels/db_login.html.twig',
    ]) {
        const res = await request.get(blockedPath);
        expect(res.status()).toBe(403);
    }

    // XHR RPC endpoints (/rpc and legacy /inc/xml_http_request_server.php) reject GET (405) and missing CSRF (403)
    for (const rpcPath of ['/rpc', '/inc/xml_http_request_server.php']) {
        const blockedXhrGet = await request.get(`${rpcPath}?f=sql_buffer&p0=0`);
        expect(blockedXhrGet.status()).toBe(405);

        const blockedXhrPost = await request.post(rpcPath, {
            form: { f: 'sql_buffer', p0: '0' },
        });
        expect(blockedXhrPost.status()).toBe(403);
    }

    // State-changing POST without CSRF token is rejected
    const blockedPost = await request.post('/database.php', {
        form: { db_login_doit: 'Login', db_login_user: 'SYSDBA', db_login_password: 'test' },
    });
    expect(blockedPost.status()).toBe(403);
});

test('live Firebird table and row CRUD via extensionless Slim 4 routes and Twig 3 DataForm', async ({ page }, testInfo) => {
    const pageErrors = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));

    const tableName = `FBWA_E2E_${testInfo.project.name.toUpperCase()}`;

    // Login using clean extensionless /database route
    await page.goto('/database');
    await page.locator('input[name="db_login_password"]').fill('test');
    await page.getByRole('button', { name: 'Login' }).click();
    await expect(page.locator('body')).toContainText('You have been successfully logged in!');

    // Create a per-browser test table (including TEXT BLOB) via /sql
    await page.goto('/sql');
    await page.evaluate((tbl) => {
        const script = `RECREATE TABLE ${tbl} (ID INTEGER NOT NULL PRIMARY KEY, LABEL VARCHAR(50), NOTES BLOB SUB_TYPE TEXT);`;
        if (window.editor) {
            window.editor.setValue(script);
            window.editor.save();
        } else {
            document.getElementById('sql_script').value = script;
        }
    }, tableName);
    await page.locator('input[name="sql_run"]').click();
    await expect(page.locator('body')).not.toContainText('Dynamic SQL Error');

    // Verify table appears in /tables (tb_show.html.twig) after reload
    await page.goto('/tables');
    await page.locator('input[name="tb_show_reload"]').click();
    await expect(page.locator('body')).toContainText(tableName);

    // Test live Table Details AJAX expand & collapse via Slim 4 RpcController (detail_view / detail_close)
    const tableDetailDiv = page.locator(`#t_${tableName}`);
    await tableDetailDiv.locator('a[data-action="detail-open"]').click();
    await expect(tableDetailDiv).toContainText('VARCHAR(50)');
    await expect(tableDetailDiv.locator('a[data-action="detail-close"]')).toBeVisible();
    await tableDetailDiv.locator('a[data-action="detail-close"]').click();
    await expect(tableDetailDiv.locator('a[data-action="detail-open"]')).toBeVisible();

    // Verify live Modify Table (tb_modify: Add Column -> Drop Column via TableAlterDdl & Twig 3 tb_modify.html.twig)
    await page.goto('/toggle_fold_panel.php?p=2&d=open');
    await page.locator('select[name="tb_modify_name"]').selectOption(tableName);
    await page.locator('input[name="tb_modify_doit"]').click();
    await page.locator('input[name="tb_modify_add"]').click();
    await expect(page.locator('input[name="cd_def_nameadd"]')).toBeVisible();
    await page.locator('input[name="cd_def_nameadd"]').fill('EXTRA_COL');
    await page.locator('select[name="cd_def_typeadd"]').selectOption('VARCHAR');
    await page.locator('input[name="cd_def_sizeadd"]').fill('20');
    await page.locator('input[name="tb_modadd_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('select[name="tb_modify_dname"]')).toContainText('EXTRA_COL');

    await page.locator('select[name="tb_modify_dname"]').selectOption('EXTRA_COL');
    await page.locator('input[name="tb_modify_del"]').click();
    await expect(page.locator('form[name="confirm_column"]')).toBeVisible();
    await page.locator('form[name="confirm_column"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('select[name="tb_modify_dname"]')).not.toContainText('EXTRA_COL');
    await page.locator('input[name="tb_modify_ready"]').click();

    // Verify live 2-step Create Table UI (tb_create + checkColConstraint JS + TableAlterDdl) & Delete Table (tb_delete)
    const uiTableName = `E2E_UI_${testInfo.project.name.toUpperCase()}`;
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.locator('input[name="tb_create_table"]').fill(uiTableName);
    await page.locator('input[name="tb_create_num"]').fill('1');
    await page.locator('form[name="tb_create_form"] input[name="tb_create_doit"]').click();
    await expect(page.locator('form[name="tb_create_col_form"]')).toBeVisible();
    await page.locator('input[name="cd_def_name0"]').fill('ID');
    await page.locator('select[name="cd_def_type0"]').selectOption('INTEGER');
    await page.locator('input[name="cd_def_primary0"]').check();
    await expect(page.locator('input[name="cd_def_notnull0"]')).toBeChecked();
    await page.locator('form[name="tb_create_col_form"] input[name="tb_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator(`#t_${uiTableName}`)).toBeVisible();

    await page.goto('/toggle_fold_panel.php?p=3&d=open');
    await page.locator('select[name="tb_delete_name"]').selectOption(uiTableName);
    await page.locator('input[name="tb_delete_doit"]').click();
    await expect(page.locator('form[name="confirm_table"]')).toBeVisible();
    await page.locator('form[name="confirm_table"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator(`#t_${uiTableName}`)).toHaveCount(0);

    // Insert a row via /data Enter Data (dt_enter.html.twig + Twig 3 data_form.html.twig + RowCrud)
    await page.goto('/data');
    await page.locator('select[name="dt_enter_name"]').selectOption(tableName);
    await page.locator('input[name="dt_enter_select"]').click();
    await expect(page.locator('form[name="dt_enter_form"]')).toBeVisible();
    await page.locator('input[name="dt_enter_field_0"]').fill('1');
    await page.locator('input[name="dt_enter_field_1"]').fill('Hello Twig 3');
    await page.locator('textarea[name="dt_enter_field_2"]').fill('Blob payload Twig 3 - ' + 'A'.repeat(60));
    await page.locator('input[name="dt_enter_insert"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');

    // Verify inserted row appears in Watch Table (tb_watch.html.twig) and test Watch Table sorting
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.locator('select[name="tb_watch_table"]').selectOption(tableName);
    await page.locator('input[name="tb_watch_select"]').click();
    await expect(page.locator('body')).toContainText('Hello Twig 3');
    await page.locator('#watchtable thead a[href*="watchtable.php?order=ID"]').click();
    await expect(page.locator('#watchtable thead')).toContainText('* ID');

    // Verify live BLOB viewer (showblob.php -> Twig 3 showblob.html.twig text & HexDumper hex mode)
    const blobHref = await page.locator('#watchtable a[href*="showblob.php"]').first().getAttribute('href');
    expect(blobHref).toBeTruthy();
    const blobPage = await page.context().newPage();
    await blobPage.goto(blobHref.startsWith('/') ? blobHref : '/' + blobHref);
    await expect(blobPage.locator('pre')).toContainText('Blob payload Twig 3');
    await blobPage.locator('select[name="blobtype"]').selectOption('hex');
    await blobPage.locator('input[name="change_blobtype"]').click();
    await expect(blobPage.locator('table.font-monospace')).toContainText('42 6c 6f 62');
    await blobPage.close();

    // Verify live CSV export to screen renders via Twig 3 iframe_content.html.twig
    await page.goto('/toggle_fold_panel.php?p=2&d=open');
    await page.locator('select[name="dt_export_source_table"]').selectOption(tableName);
    await page.locator('input[name="dt_export_doit"]').click();
    await expect(page.frameLocator('iframe[name="adm_export_iframe"]').locator('pre')).toContainText('Hello Twig 3');

    // Switch export format to SQL via live AJAX RPC (data_export_format_options) and verify live SQL dump via ExportFormatter
    await page.locator('select[name="dt_export_format"]').selectOption('sql');
    await expect(page.locator('#dt_export_format_options input[name="dt_export_sql_cnames"]')).toBeVisible();
    await page.locator('input[name="dt_export_doit"]').click();
    await expect(page.frameLocator('iframe[name="adm_export_iframe"]').locator('pre')).toContainText('INSERT INTO');
    await expect(page.frameLocator('iframe[name="adm_export_iframe"]').locator('pre')).toContainText("'Hello Twig 3'");

    // Verify live CSV Import (dt_import -> CsvImportPlanner + parameterized INSERT with text BLOB)
    await page.goto('/toggle_fold_panel.php?p=3&d=open');
    await page.locator('select[name="dt_import_table"]').selectOption(tableName);
    await page.locator('input[name="dt_import_file"]').setInputFiles({
        name: 'import.csv',
        mimeType: 'text/csv',
        buffer: Buffer.from('2,"Imported CSV Row","Imported BLOB text"\n', 'utf-8'),
    });
    await page.locator('input[name="dt_import_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('#watchtable')).toContainText('Imported CSV Row');

    // Verify Watch Table sort direction toggle (ASC -> DESC -> ASC via WatchTableHelper::toggleSort)
    await page.locator('#watchtable thead a[href*="watchtable.php?order=ID"]').click();
    await expect(page.locator('#watchtable thead')).toContainText('ID *');
    await page.locator('#watchtable thead a[href*="watchtable.php?order=ID"]').click();
    await expect(page.locator('#watchtable thead')).toContainText('* ID');

    // Edit the row via Watch Table -> Twig 3 dt_edit + data_form.html.twig + RowCrud::buildUpdateStatement
    await page.locator('a[href*="watchtable.php?edit="]').first().click();
    await expect(page.locator('form[name="dt_edit_form_1"]')).toBeVisible();
    await page.locator('input[name="dt_edit_field_1_1"]').fill('Updated Twig 3');
    await page.locator('input[name="dt_edit_save_1"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).toContainText('Updated Twig 3');

    // Delete the row via Watch Table -> Twig 3 confirm.html.twig
    await page.locator('a[href*="watchtable.php?del="]').first().click();
    await expect(page.locator('form[name="confirm_row1"]')).toBeVisible();
    await page.locator('form[name="confirm_row1"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).not.toContainText('Updated Twig 3');

    // Verify live Accessories Exception lifecycle (Create -> List -> Modify -> Delete via Twig 3 acc_exc & SchemaObjectDdl)
    const excName = `E2E_EXC_${testInfo.project.name.toUpperCase()}`;
    await page.goto('/accessories');
    await page.goto('/toggle_fold_panel.php?p=6&d=open');
    await page.locator('input[name="acc_exc_create"]').click();
    await expect(page.locator('form[name="create_exc_form"]')).toBeVisible();
    await page.locator('input[name="def_exc_name"]').fill(excName);
    await page.locator('input[name="def_exc_msg"]').fill('Initial Firebird Exception');
    await page.locator('input[name="acc_exc_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).toContainText(excName);
    await expect(page.locator('body')).toContainText('Initial Firebird Exception');

    await page.locator('select[name="acc_exc_mod_name"]').selectOption(excName);
    await page.locator('input[name="acc_exc_mod"]').click();
    await expect(page.locator('form[name="modify_exc_form"]')).toBeVisible();
    await page.locator('input[name="def_exc_msg"]').fill('Updated Firebird Exception');
    await page.locator('input[name="acc_exc_mod_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).toContainText('Updated Firebird Exception');

    await page.locator('select[name="acc_exc_del_name"]').selectOption(excName);
    await page.locator('input[name="acc_exc_del"]').click();
    await expect(page.locator('form[name="confirm_exc"]')).toBeVisible();
    await page.locator('form[name="confirm_exc"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).not.toContainText('Updated Firebird Exception');

    // Verify live Accessories Generator lifecycle (Create with start value 42 -> Drop via confirm_generator)
    const genName = `E2E_GEN_${testInfo.project.name.toUpperCase()}`;
    const genRow = page.locator('form[name="acc_gen_form"] td', { hasText: genName }).locator('xpath=ancestor::tr[1]');
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.locator('input[name="acc_gen_name"]').fill(genName);
    await page.locator('input[name="acc_gen_start"]').fill('42');
    await page.locator('input[name="acc_gen_create"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(genRow).toBeVisible();
    await expect(genRow).toContainText('42');
    await genRow.locator('input[name^="acc_gen_drop_"]').click();
    await expect(page.locator('form[name="confirm_generator"]')).toBeVisible();
    await page.locator('form[name="confirm_generator"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(genRow).toHaveCount(0);

    // Verify live Accessories View lifecycle (Create with LIKE '%Twig%' -> AJAX detail_view/detail_close -> Drop via confirm_view)
    const viewName = `E2E_VIEW_${testInfo.project.name.toUpperCase()}`;
    const viewDetailDiv = page.locator(`#v_${viewName}`);
    await page.goto('/toggle_fold_panel.php?p=5&d=open');
    await page.locator('input[name="acc_view_create"]').click();
    await expect(page.locator('textarea[name="def_view_source"]')).toBeVisible();
    await page.locator('textarea[name="def_view_source"]').fill(
        `CREATE VIEW ${viewName} (ID, LABEL) AS SELECT ID, LABEL FROM ${tableName} WHERE LABEL LIKE '%Twig%'`
    );
    await page.locator('input[name="acc_view_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(viewDetailDiv).toBeVisible();
    await viewDetailDiv.locator('a[data-action="detail-open"]').click();
    await expect(viewDetailDiv).toContainText("LIKE '%Twig%'");
    await expect(viewDetailDiv.locator('a[data-action="detail-close"]')).toBeVisible();
    await viewDetailDiv.locator('a[data-action="detail-close"]').click();
    await expect(viewDetailDiv.locator('a[data-action="detail-open"]')).toBeVisible();

    await page.locator('select[name="acc_delview_name"]').selectOption(viewName);
    await page.locator('input[name="acc_view_del"]').click();
    await expect(page.locator('form[name="confirm_view"]')).toBeVisible();
    await page.locator('form[name="confirm_view"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(viewDetailDiv).toHaveCount(0);

    // Verify live Accessories Index lifecycle (Create non-unique active -> verify Unique=No -> Sort -> Modify to Unique+Inactive -> Drop via confirm_index)
    const idxName = `E2E_IDX_${testInfo.project.name.toUpperCase()}`;
    const idxRow = page.locator('td.detail', { hasText: idxName }).locator('xpath=ancestor::tr[1]');
    await page.goto('/toggle_fold_panel.php?p=0&d=open');
    await page.locator('input[name="acc_index_create"]').click();
    await expect(page.locator('input[name="def_index_name"]')).toBeVisible();
    await expect(page.locator('input[name="def_index_activ"]')).toBeChecked();
    await page.locator('input[name="def_index_name"]').fill(idxName);
    await page.locator('select[name="def_index_table"]').selectOption(tableName);
    await page.locator('input[name="def_index_segs"]').fill('LABEL');
    await page.locator('input[name="acc_ind_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(idxRow).toBeVisible();
    await expect(idxRow.locator('td').nth(1)).toHaveText('Yes');
    await expect(idxRow.locator('td').nth(2)).toHaveText('No');

    await page.locator('a[href*="idxorder=1&order=table"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(idxRow).toBeVisible();

    await page.locator('select[name="acc_index_mname"]').selectOption(idxName);
    await page.locator('input[name="acc_index_mod"]').click();
    await expect(page.locator('form[name="acc_indmod_form"]')).toBeVisible();
    await page.locator('input[name="def_index_activ"]').uncheck();
    await page.locator('input[name="def_index_uniq"]').check();
    await page.locator('input[name="acc_modind_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(idxRow).toBeVisible();
    await expect(idxRow.locator('td').nth(1)).toHaveText('No');
    await expect(idxRow.locator('td').nth(2)).toHaveText('Yes');

    await page.locator('select[name="acc_index_dname"]').selectOption(idxName);
    await page.locator('input[name="acc_index_del"]').click();
    await expect(page.locator('form[name="confirm_index"]')).toBeVisible();
    await page.locator('form[name="confirm_index"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(idxRow).toHaveCount(0);

    // Verify live Accessories Domain lifecycle (Create with CHECK > 0 -> verify VALUE > 0 -> Drop via confirm_domain)
    const domName = `D_E2E_${testInfo.project.name.toUpperCase()}`;
    await page.goto('/toggle_fold_panel.php?p=4&d=open');
    await page.locator('input[name="acc_domain_create"]').click();
    await expect(page.locator('input[name="cd_def_namedom"]')).toBeVisible();
    await page.locator('input[name="cd_def_namedom"]').fill(domName);
    await page.locator('select[name="cd_def_typedom"]').selectOption('INTEGER');
    await page.locator('input[name="cd_def_check"]').fill('> 0');
    await page.locator('input[name="cd_def_notnull"]').check();
    await page.locator('input[name="acc_dom_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).toContainText(domName);
    await expect(page.locator('body')).toContainText('VALUE > 0');

    await page.locator('select[name="acc_domain_dname"]').selectOption(domName);
    await page.locator('input[name="acc_domain_del"]').click();
    await expect(page.locator('form[name="confirm_domain"]')).toBeVisible();
    await page.locator('form[name="confirm_domain"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(page.locator('body')).not.toContainText(domName);

    // Verify live Roles lifecycle on /users (Create via Bootstrap 5 modal -> Grant PUBLIC -> Revoke PUBLIC -> Delete)
    const roleName = `E2E_ROLE_${testInfo.project.name.toUpperCase()}`;
    const roleRow = page.locator(`input[name="usr_role_dname"][value="${roleName}"]`).locator('xpath=ancestor::tr[1]');
    await page.goto('/users');
    await page.goto('/toggle_fold_panel.php?p=1&d=open');
    await page.locator('button[data-bs-target="#createRoleModal"]').click();
    await expect(page.locator('#createRoleModal')).toBeVisible();
    await page.locator('#createRoleModal input[name="usr_role_name"]').fill(roleName);
    await page.locator('#createRoleModal input[name="usr_role_create"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(roleRow).toBeVisible();

    await page.locator('select[name="usr_role_addname"]').selectOption(roleName);
    const addUserField = page.locator('[name="usr_role_adduser"]');
    if (await addUserField.evaluate((el) => el.tagName === 'SELECT')) {
        await addUserField.selectOption('PUBLIC');
    } else {
        await addUserField.fill('PUBLIC');
    }
    await page.locator('input[name="usr_role_add"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(roleRow).toContainText('PUBLIC');

    await page.locator('select[name="usr_role_removename"]').selectOption(roleName);
    const removeUserField = page.locator('[name="usr_role_removeuser"]');
    if (await removeUserField.evaluate((el) => el.tagName === 'SELECT')) {
        await removeUserField.selectOption('PUBLIC');
    } else {
        await removeUserField.fill('PUBLIC');
    }
    await page.locator('input[name="usr_role_remove"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(roleRow).not.toContainText('PUBLIC');

    await roleRow.locator('input[name="usr_role_del"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(roleRow).toHaveCount(0);

    // Verify live Users Management lifecycle on /users (Create -> Modify -> Delete via confirm_user)
    const userName = `E2E_USR_${testInfo.project.name.toUpperCase()}`;
    const userRow = page.locator('table.table-hover td', { hasText: userName }).locator('xpath=ancestor::tr[1]');
    await page.goto('/toggle_fold_panel.php?p=0&d=open');
    await page.locator('input[name="usr_user_create"]').click();
    await expect(page.locator('input[name="def_user_name"]')).toBeVisible();
    await page.locator('input[name="def_user_name"]').fill(userName);
    await page.locator('input[name="def_user_pw"]').fill('E2ePass123!');
    await page.locator('input[name="def_user_pwa"]').fill('E2ePass123!');
    await page.locator('input[name="def_user_fname"]').fill('Ada');
    await page.locator('input[name="def_user_lname"]').fill('Lovelace');
    await page.locator('input[name="usr_user_create_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(userRow).toBeVisible();
    await expect(userRow).toContainText('Ada');
    await expect(userRow).toContainText('Lovelace');

    await page.locator('select[name="usr_user_mname"]').selectOption(userName);
    await page.locator('input[name="usr_user_mod"]').click();
    await expect(page.locator('input[name="def_user_name"][readonly]')).toBeVisible();
    await page.locator('input[name="def_user_fname"]').fill('Grace');
    await page.locator('input[name="def_user_lname"]').fill('Hopper');
    await page.locator('input[name="usr_user_mod_doit"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(userRow).toBeVisible();
    await expect(userRow).toContainText('Grace');
    await expect(userRow).toContainText('Hopper');

    await page.locator('select[name="usr_user_dname"]').selectOption(userName);
    await page.locator('input[name="usr_user_del"]').click();
    await expect(page.locator('form[name="confirm_user"]')).toBeVisible();
    await page.locator('form[name="confirm_user"] input[name="confirm_yes"]').click();
    await expect(page.locator('body')).not.toContainText('Firebird Error');
    await expect(userRow).toHaveCount(0);

    // Clean up test table
    await page.goto('/sql');
    await page.evaluate((tbl) => {
        const script = `DROP TABLE ${tbl};`;
        if (window.editor) {
            window.editor.setValue(script);
            window.editor.save();
        } else {
            document.getElementById('sql_script').value = script;
        }
    }, tableName);
    await page.locator('input[name="sql_run"]').click();
    await expect(page.locator('body')).not.toContainText('Dynamic SQL Error');

    expect(pageErrors).toEqual([]);
});
