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
});
