# ChangeLog

## Version 3.5.0 (21.12.2026)

* [security:] Eliminated OS command injection (`CWE-78`) by replacing shell-interpolated `exec()` / `ibwa_escapeshellarg()` with `proc_open()` argument arrays and passing `isql-fb` credentials via `ISC_USER`/`ISC_PASSWORD` environment variables.
* [security:] Fixed unauthenticated Local File Inclusion (`CWE-98`) by enforcing a strict language allowlist across `settings.php`, `get_language_file()`, `toggle_fold_panel.php`, `showimage.php`, and cookie parsing.
* [security:] Eliminated plaintext credential exposure (`CWE-200`/`CWE-312`/`CWE-377`): gated `inc/display_variable.php` and `inc/kill_session.php` behind `DEBUG === true`, stopped rendering `$s_login['password']` in `panels/db_login.php`, and defaulted `DEBUG_FILES` to `false` with `0600` temp files.
* [security:] Eliminated SQL injection (`CWE-89`) across structured endpoints (`inc/xml_http_request_server.php`, `showblob.php`, `showimage.php`, `watchtable.php`, `inc/handle_watchtable.inc.php`, `inc/foreign_keys.inc.php`, `inc/system_table.inc.php`, `tables.php`, `data.php`, `accessories.php`, `database.php`, and `inc/*.inc.php`) using parameterized queries, schema identifier allowlisting, and strict `WHERE` predicate parsing.
* [security:] Mitigated Reflected and Stored XSS (`CWE-79`) across views, panels, CodeMirror hints, AJAX responses, and `url_session()`; replaced `$_SERVER['PHP_SELF']` with `$_SERVER['SCRIPT_NAME']` and enforced image MIME allowlists with `X-Content-Type-Options: nosniff` in `showimage.php`.
* [security:] Added application-wide CSRF token protection (`CWE-352`) across all POST forms and state-changing GET endpoints.
* [security:] Fixed database restore path traversal (`CWE-22`), hardened `is_allowed_db()` with `realpath()`, added optional `$ALLOWED_HOSTS` SSRF protection, hardened `$SQL_DISABLE` against comment/whitespace bypasses, and enforced consistent panel permission checks.
* [security:] Hardened sessions (`HttpOnly`, `Secure`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id(true)` on login), removed `php_session_id` from JS and URLs, and fixed `logout.php`.
* [security:] Added HTTP security headers (CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, HSTS), upgraded Bootstrap to 3.4.1 and pinned jQuery to 3.7.1 over HTTPS, sanitized export download filenames, added `.htaccess` webroot protections, and hardened Docker/CI workflows and Dependabot.
* [enhancement:] Modernized PHP 8.3–8.6 & Firebird 3/4/5 support (charset conversion, text BLOB handling, `SET TERM` parsing, ignore-BLOB export option) and added PHPUnit security/unit tests (`tests/Unit/SecurityTest.php`) and Playwright E2E tests.

## Version 3.4.2 (24.02.2026)

* [enhancement:] Refactored all AJAX calls to use the modern `fetch` API.
* [enhancement:] Removed the outdated and insecure `XMLHttpRequestClient.js` library.

## Version 3.4.1 (27.02.2020)

* [enhancement:] Adjust "Accessories" page UI.
* [enhancement:] Remove Crowdin badge from footer.
* [enhancement:] Update debug_funcs.inc.php
* [bugfix:] Don't warn if "isql" is "isql-fb" on Linux
* [typo:] Correct typo: firebirid -> firebird
* [bugfix] fix sql create database
* [enhancement:] Add Character Sets
* [enhancement:] Quiet PHP7.2 deprecation warning …
* [enhancement:] Further create_function refactor
* [enhancement:] Remove unused/outdated markableFbwaTable.
* [enhancement:] cosmetics

## Version 3.4.0 (27.11.2016)

* [enhancement:] Published on npm
* [enhancement:] Introduce CHANGELOG.md
* [enhancement:] Rename README to README.md (alse updated structure, markdown, info badges)
* [enhancement:] Update translations
* [bugfix:] Update export.inc.php (.csv)
* [bugfix:] Suffixes GDB etc should be off by default
* [enhancement:] Review Exceptions & indices from Accessories.

## Version 3.3.0 (06.01.2016)

* [enhancement:] Review User Page. Modal popup for Role creation. Delete role button for each role.
* [enhancement:] Users: Remove "Customizing" panel. Is not database/server related.
* [enhancement:] Initial integration with Crowdin. Convert all files to UTF-8.
* [enhancement:] Update Romanian & Russian translations.
* [enhancement:] UI improvements: Roles, Users, Exceptions, UDF, Table comments.
* [enhancement:] Integration with CodeMirror.
* [enhancement:] In-browser code editor <http://codemirror.net/>

## Version 3.2.2 (24.11.2015)

* [enhancement:] Remove unused php function related to icon paths

## Version 3.2.1 (24.11.2015)

* [enhancement:] Mostly code cleanups : Remove unused js functions , Replace vanilla selectors with jquery selectors

## Version 3.2.0 (23.11.2015)

* [enhancement:] Admin page UI improvements.

## Version 3.1.0 (11.11.2015)

* [enhancement:] No info panel. Now is notification area with dismissible alerts.
* [enhancement:] SQL page review.

## Version 3.0.2 (10.11.2015)

* [enhancement:] Update bootstrap version and theme.
* [enhancement:] Database & Tables page. UI improvements. Delete all images.
* [enhancement:] Sticky footer with project github link, full version and debug info.
* [enhancement:] Header user menu with connection string & Logout.

## Version 3.0.1 (06.11.2015)

* [enhancement:] Improvements to UI , @dumitru replaced the png maximize/minimize icons with glyphicons
