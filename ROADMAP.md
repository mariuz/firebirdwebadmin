# FirebirdWebAdmin Security & Hardening Roadmap

This roadmap tracks prioritized security, privacy, and infrastructure hardening work identified during the repository security audit.

---

## Phase 1 — Critical Security Fixes (P0)

Address pre-authentication RCE, LFI, credential exposure, and SQL injection in structured endpoints.

- [x] **Eliminate OS Command Injection (`CWE-78`)**
  - Replace `ibwa_escapeshellarg()` and shell-interpolated `exec()` calls in `inc/functions.inc.php` (`exec_command`, `isql_execute`, `isql_get_metadata`) with `proc_open()` using an argument array (no shell invocation).
  - Stop persisting unauthenticated `db_login_host` / `db_login_database` values in `$_SESSION['s_login']` before `db_connect()` succeeds (`database.php`).
  - Require `$connected = true` before running `fb_lock_print` in `admin.php` (`adm_server`) and `isql_execute()` in `sql.php` (`sql_plan`).
  - Validate/restrict `db_create` inputs in `database.php` before invoking `isql-fb`.
- [x] **Fix Unauthenticated Local File Inclusion (`CWE-98` / `CWE-22`)**
  - Enforce a strict allowlist (`get_customize_languages()` mapped to fixed filenames) for `usr_cust_language` in `settings.php`, `set_customize_settings()` in `inc/functions.inc.php`, and `get_language_file()`.
  - Route `toggle_fold_panel.php` and `showimage.php` through the validated `get_language_file()` helper instead of concatenating `$s_cust['language']` into `include`/`require`.
- [x] **Eliminate Plaintext Credential Exposure (`CWE-200` / `CWE-215` / `CWE-312` / `CWE-377`)**
  - Gate `inc/display_variable.php` strictly behind `DEBUG === true`, redact password keys, and HTML-escape `debug_var()` output.
  - Stop rendering plaintext `$s_login['password']` in the `value` attribute of `panels/db_login.php`.
  - Change `DEBUG_FILES` default from `true` to `false` in `inc/configuration.inc.php`; create temporary SQL files via `tempnam()` with `0600` permissions and delete them in a `finally` block.
  - Pass `isql-fb` credentials via `proc_open()` environment variables (`ISC_USER`, `ISC_PASSWORD`) instead of `-p` CLI arguments.
- [x] **Eliminate SQL Injection in Structured Endpoints (`CWE-89`)**
  - Parameterize `WHERE` lookups and value filters with `fbird_prepare()` / `fbird_execute()` across `inc/xml_http_request_server.php` (`fk_values`, `systable_filter_fields`, `systable_filter_values`, `detail_view`), `showblob.php`, `showimage.php`, `watchtable.php`, `inc/handle_watchtable.inc.php`, `inc/system_table.inc.php`, and `inc/functions.inc.php` (`get_dependencies`, `get_table_fields`, `update_row`).
  - Allowlist all table, column, role, and system-table identifiers against verified schema metadata (`$s_tables`, `$s_fields`, `get_system_tables()`) across `tables.php`, `data.php`, `user.php`, `accessories.php`, `database.php`, `inc/foreign_keys.inc.php` (`get_fk_lookups_data`), `inc/roles.inc.php`, `inc/indices.inc.php`, `inc/domains.inc.php`, `inc/udfs.inc.php`, and `inc/exceptions.inc.php`.
  - Cast numeric `ORDER BY` / `ROWS` parameters to `(int)` and allowlist sort directions (`ASC` / `DESC`).

---

## Phase 2 — High-Priority Web Security & Access Control (P1)

Eliminate XSS, CSRF, path traversal, authorization bypasses, and session weaknesses.

- [x] **Fix Widespread Reflected & Stored XSS (`CWE-79`)**
  - Replace `$_SERVER['PHP_SELF']` with `$_SERVER['SCRIPT_NAME']` and HTML-escape all form `action` URLs (`url_session()` and `panels/*.php`, `inc/DataForm.php`, `showblob.php`).
  - Serialize inline JavaScript values with `json_encode(..., JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)` in `inc/javascript.inc.php` (`js_global_variables()`, `xml_http_request_server_url()`) and `panels/sql_enter.php` (CodeMirror `hintOptions.tables`).
  - Escape all HTML output with `fb_escape_html()` / `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` across `inc/xml_http_request_server.php`, `views/header.php`, `views/menu.php`, `panels/info.php`, `panels/sql_output.php`, `panels/confirm.php`, `panels/tb_watch.php`, `panels/usr_user.php`, `panels/usr_role.php`, `panels/adm_server.php`, `panels/db_create.php`, `panels/db_delete.php`, `showblob.php`, `iframe_content.php`, `inc/functions.inc.php` (`fb_error`), and metadata renderers in `inc/*.inc.php`.
  - Replace unsafe `javascript:` hrefs (`inc/handle_watchtable.inc.php`) with `data-*` attributes + JSON-encoded JS arguments in `inc/panel_elements.inc.php`.
  - Reject unknown/non-image MIME types in `showimage.php` (never fall back to `text/html`), use `image/jpeg`, and send `X-Content-Type-Options: nosniff`.
- [x] **Add Application-Wide CSRF Protection (`CWE-352`)**
  - Implement per-session CSRF tokens (`bin2hex(random_bytes(32))`) verified with `hash_equals()` in `inc/script_start.inc.php` and inject `csrf_field()` into all POST forms.
  - Protect state-changing GET endpoints (`watchtable.php?edit/del`, `logout.php`, `inc/kill_session.php`) with CSRF token validation and harden `toggle_fold_panel.php` / `inc/xml_http_request_server.php`.
- [x] **Fix Restore Path Traversal & Database Path/Host Restrictions (`CWE-22` / `CWE-918`)**
  - Apply `basename()` and canonical trailing separator via `get_backup_filename()` to `$s_restore['source']` in `admin.php` (matching backup behavior).
  - Canonicalize paths with `realpath()` in `is_allowed_db()` (`inc/functions.inc.php`) and add configurable `$ALLOWED_HOSTS` / `is_allowed_host()` to prevent SSRF via `db_login_host` / `db_create_host` / `db_delete_host`.
- [x] **Enforce Consistent Authorization & Configuration Controls (`CWE-862` / `CWE-184`)**
  - Add `have_panel_permissions(..., true)` checks to `tb_dropfields_doit` / `tb_droptables_doit` (`tables.php`), all `confirm_yes` handlers (`database.php`, `tables.php`, `accessories.php`, `user.php`), `watchtable.php` (also checking `$s_wt['edit']` / `$s_wt['delete']`), `showblob.php`, `showimage.php`, and `inc/xml_http_request_server.php`.
  - Pass `$connected = true` to `have_panel_permissions()` across `admin.php` and `tables.php`, and fix the active-DB comparison bug (`$s_login['database'] == $s_delete_db['database']`) in `database.php`.
  - Harden `$SQL_DISABLE` via `is_sql_command_disabled()` (stripping comments and normalizing whitespace before matching) and enforce it consistently on `sql_run`, `sql_plan`, and `data.php` query exports.
- [x] **Harden Session Management & Fix Logout (`CWE-384` / `CWE-598` / `CWE-614` / `CWE-613`)**
  - Set `HttpOnly`, `Secure` (when HTTPS), `SameSite=Lax`, `session.use_strict_mode=1`, and `session.use_only_cookies=1` via `fbwa_start_session()`.
  - Call `session_regenerate_id(true)` upon successful login in `database.php`.
  - Remove `php_session_id` from `js_global_variables()` (`inc/javascript.inc.php`) and remove URL query-string session ID fallback (`inc/session.inc.php`).
  - Fix `logout.php` to clear `$_SESSION`, expire the session cookie, call `session_destroy()`, and redirect before outputting any HTML.

---

## Phase 3 — Defense-in-Depth, Dependencies & Infrastructure (P2)

Close redirect/header/cookie edge cases and harden browser headers, frontend dependencies, Docker, and CI/CD.

- [x] **Fix Open Redirect, Header Parameter Injection & Cookie Serialization (`CWE-601` / `CWE-113` / `CWE-20`)**
  - Reject protocol-relative `//` URLs in `settings.php` (`preg_match('#^/(?!/|\\\\)#', $referer)`) and call `exit;` immediately after `header('Location: ...')`.
  - Sanitize `$filename` via `sanitize_export_filename()` in `send_export_headers()` (`inc/functions.inc.php`) and switch `Content-Disposition` from `inline` to `attachment` with `X-Content-Type-Options: nosniff`.
  - Strip delimiter characters (`\r`, `\n`, `|`, `#`) in `set_customize_cookie()` and set `HttpOnly`, `Secure` (when HTTPS), and `SameSite=Lax` flags.
- [x] **Add HTTP Security Headers & Upgrade Frontend Assets (`CWE-693` / `CWE-829`)**
  - Emit `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Strict-Transport-Security` (over HTTPS), and `Content-Security-Policy` in `send_http_headers()`.
  - Upgrade Bootstrap from 3.3.7 to 3.4.1, pin jQuery to 3.7.1, and switch all CDN URLs to explicit `https://` in `views/header.php`, `views/footer.php`, and `inc/functions.inc.php`.
  - Harden `js/miscellaneous.js` (`document.getElementById`, relative URL resolution, allowlisted callback names).
- [x] **Harden Webroot, Docker & CI/CD (`CWE-538` / `CWE-798`)**
  - Add `.htaccess` blocking direct HTTP access to `/inc/` (except `xml_http_request_server.php`), `/panels/`, `/views/`, `/lang/`, `/tests/`, dotfiles (`.git`), and metadata/backup files; restrict `lang/check_languages.php` to `PHP_SAPI === 'cli'`.
  - Harden `.github/docker/php-apache-firebird/Dockerfile` (`ServerTokens Prod`, `ServerSignature Off`, `AllowOverride All`, `expose_php = Off`, hardened PHP session ini) and `docker-compose.yml` (bind ports to `127.0.0.1`, externalize `FIREBIRD_ROOT_PASSWORD` via env var).
  - Upgrade `.github/workflows/codeql.yml` to `actions/checkout@v4` and `github/codeql-action/*@v3` with top-level `permissions: {}`.
  - Configure `.github/dependabot.yml` for `composer`, `npm`, `docker`, and `github-actions`, and add explicit `permissions: { contents: read }` to `phpunit.yml` and `playwright.yml`.

---

## Phase 4 — Deep Hardening, Regression Tests & Modernization (P3)

Strengthen remaining defense-in-depth boundaries, structured serialization, DDL builders, and automated security regression testing.

- [x] **Add Direct-Access Guards to Internal Templates (`CWE-425`)**
  - Enforce `if (!defined('VERSION')) { http_response_code(403); exit; }` at the top of all `panels/*.php` and `views/*.php` templates so non-Apache servers (Nginx, Caddy, PHP built-in) also block direct execution.
- [x] **Harden Iframe Jobs, XHR RPCs & Customization Cookies (`CWE-330` / `CWE-352` / `CWE-20`)**
  - Replace `md5(uniqid(...))` iframe job keys in `database.php`, `data.php`, and `admin.php` with `bin2hex(random_bytes(16))`, and re-verify `have_panel_permissions()` in `iframe_content.php`.
  - Migrate `inc/xml_http_request_server.php` and `js/miscellaneous.js` (`doRequest`, `requestFKValues`) from GET to CSRF-protected POST requests (`X-CSRF-Token`), and remove dead legacy JSRS code.
  - Migrate `set_customize_cookie()` / `set_customize_settings()` (`inc/functions.inc.php`) from custom `\n`/`|`/`#` delimiters (v3) to schema-validated JSON (v4), also fixing the legacy field-offset mismatch.
- [x] **Harden DDL Builders & Neutralize CSV Formula Injection (`CWE-89` / `CWE-1236`)**
  - Validate/quote identifiers, datatypes, numeric sizes/precision/scale, and foreign-key referential actions (`NO ACTION` / `CASCADE` / `SET DEFAULT` / `SET NULL`) in `build_coldef()`, `build_datatype()`, `tables.php` (`tb_create_doit`, `tb_modadd_doit`, `tb_modcol_doit`), `inc/domains.inc.php` (`create_domain`, `modify_domain`), and `inc/triggers.inc.php` (`trigger_create_source`, `modify_trigger`).
  - Neutralize spreadsheet formula prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`) for non-numeric cells in `csv_value()` (`inc/export.inc.php`).
- [x] **Expand Automated Security Regression Coverage**
  - Add PHPUnit tests in `tests/Unit/SecurityTest.php` covering direct-access guards, JSON customize cookie round-trip/validation, DDL builder validation, and CSV formula neutralization.
  - Add Playwright E2E security regression tests in `tests/e2e/example.spec.js` (HTTP security headers, blocked `/inc/display_variable.php` & `/panels/db_login.php`, CSRF enforcement, and login/logout session termination).
- [x] **Subresource Integrity (SRI), Static Headers & Dependency Updates**
  - Merged Dependabot PRs #48–#51 (`@playwright/test` 1.66.0, `actions/checkout` v7, `actions/setup-node` v7, `github/codeql-action` v4).
  - Added verified SHA-384 `integrity` hashes and `crossorigin="anonymous"` to all Bootstrap, jQuery, and CodeMirror CDN assets across `views/header.php`, `views/footer.php`, and `html_head()`, removed obsolete IE8 shims (`oss.maxcdn.com`), tightened CSP (`base-uri 'self'`, `form-action 'self'`, `object-src 'none'`), and enabled Apache `mod_headers` baseline security headers in `.htaccess` and `Dockerfile`.
- [x] **Strict Nonce-Based CSP & Delegated Event Handling (`CWE-79`)**
  - Replaced all inline `onClick`/`onChange` attributes and `javascript:` URIs across `inc/`, `panels/`, and `showblob.php` with `data-action` attributes and central event delegation in `js/miscellaneous.js`.
  - Removed legacy `with`/`eval` from `js_checkColConstraint()` and fixed `panels/tb_show.php` form CSRF token rendering.
  - Added per-request cryptographic CSP nonces (`csp_nonce()`, `csp_nonce_attr()`) and dropped `'unsafe-inline'` from CSP `script-src`, verified by both PHPUnit and Playwright E2E regression tests.
---

## Phase 5 — Self-Hosted Assets & UI Modernization (P4)

Eliminate external CDN runtime dependencies for air-gapped/intranet deployments and modernize the frontend stack.

- [x] **Bundle Frontend Assets Locally & Enforce Pure `'self'` CSP (`CWE-829`)**
  - Bundled SHA-384 verified Bootstrap 3.4.1 (CSS, JS, and Glyphicons fonts), jQuery 3.7.1, and CodeMirror 5.52.0 locally under `assets/lib/` so FirebirdWebAdmin works 100% offline with zero third-party runtime CDN requests.
  - Tightened `Content-Security-Policy` to pure `'self'` + per-request script nonces (zero external hosts in `script-src`, `style-src`, or `font-src`), and configured CodeQL to ignore vendored files under `assets/lib`.
- [x] **Upgrade Bootstrap 3 → 5 & Modernize Panel Layouts**
  - Upgraded bundled Bootstrap to 5.3.3 (`bootstrap.min.css` + `bootstrap.bundle.min.js`) and removed jQuery completely, refactoring `js/miscellaneous.js` to vanilla DOM.
  - Migrated `views/menu.php`, `views/footer.php`, `panels/info.php`, `panels/usr_role.php`, `panels/tb_showselectable.php`, and all panels/includes from Bootstrap 3 classes (`navbar-default`, `panel-default`, `btn-default`, `btn-xs`, `form-group`, `data-toggle`/`data-dismiss`, `glyphicon-*`) to Bootstrap 5 + inline SVG icons (`fbwa_icon()`).
  - Expanded Playwright E2E coverage across all application pages with automated full-page screenshots uploaded as CI artifacts.

---

## Phase 6 — Code Quality, Static Analysis & CI Modernization

Add automated PHP static analysis, optimize CI workflow concurrency, document the Bootstrap 5 UI with screenshots, and polish remaining edge cases.

- [x] **Add Bootstrap 5 UI Screenshots to `README.md`**
  - Added curated screenshots (`docs/screenshots/{database-login,sql-editor,data-export,users-management}.png`) and a `Screenshots` section in `README.md`.
- [x] **Add PHPStan Static Analysis to CI**
  - Add `phpstan/phpstan` (`dev-dependency`), `phpstan.neon`, and Firebird extension stubs (`tests/stubs/firebird.php`) and run PHPStan in `.github/workflows/phpunit.yml`.
- [x] **Optimize CI Concurrency & Polish Screenshot/Error Output**
  - Add `concurrency` groups with `cancel-in-progress: true` to `phpunit.yml`, `playwright.yml`, and `codeql.yml` so rapid pushes never pile up stale queued runs.
  - Strip legacy `<b>` tags from `BAD_BINPATH` in `exec_command()` so HTML-escaped error banners render cleanly, and wait for Bootstrap 5 modal fade-in completion before capturing `02-settings-modal.png`.

---

## Phase 7 — v4.0 Micro-Framework Rearchitecture (Slim 4 + Twig 3 + PSR-4 `src/`)

Staged strangler-fig migration from procedural PHP + global session soup to a clean, modular Slim 4 + Twig 3 application while keeping all CI tests green at every stage.

- [x] **Stage 1 — Foundation, PSR-4 `src/` Core & Twig Base Layout**
  - Add `slim/slim`, `slim/psr7`, and `twig/twig` to `composer.json` with PSR-4 `FirebirdWebAdmin\` autoloading (`src/`), update Docker/Compose to bundle Composer runtime dependencies, and block direct HTTP access to `src/` & `templates/` in `.htaccess`.
  - Extract `inc/functions.inc.php` monolith responsibilities into cohesive classes: `src/Security/` (`Csrf`, `Csp`, `Identifiers`, `WhereParser`, `SqlGuard`, `ProcessRunner`, `PathPolicy`), `src/Database/` (`Charset`, `SqlSplitter`, `DdlBuilder`, `CsvSanitizer`), `src/Core/` (`CustomizationCookie`, `LanguageRegistry`), and `src/View/` (`TwigFactory`, `UiHelper`).
  - Introduce Slim 4 bootstrap (`src/AppFactory.php`), PSR-15 security headers & CSRF middleware (`src/Middleware/`), and Bootstrap 5 Twig 3 base templates (`templates/layout.html.twig`, `templates/partials/*.html.twig`), delegating legacy `inc/` helpers to `src/` (-834 LOC from `inc/functions.inc.php`).
  - Expand PHPStan (`phpstan.neon`) and PHPUnit (`tests/Unit/ArchitectureTest.php`) to analyze and test `src/` directly.
- [x] **Stage 2 — Live Twig 3 Page Shell, Core Services & Slim 4 Action Controllers**
  - Added typed `SessionManager`, `RedirectValidator`, `FirebirdConnection`, `SessionMiddleware`, and `PageRenderer` services under `src/`.
  - Switched all 7 main pages (`inc/script_end.inc.php`) to render live through Twig 3 (`templates/page.html.twig`, `templates/layout.html.twig`, `templates/partials/{navbar,alerts,footer,settings_modal}.html.twig`) and removed obsolete PHP `views/` and `panels/info.php`.
  - Converted `index.php` (replacing static `index.html`), `logout.php`, `settings.php`, and `toggle_fold_panel.php` into 3-line Slim 4 front-controller entrypoints backed by `HealthController`, `AuthController`, `SettingsController`, and `PanelController`, plus `.htaccess` extensionless Slim 4 routing (`/health`, `/logout`, `/settings`, `/panel/toggle`).
- [x] **Stage 3 — Page Controllers, Twig Panels, Session Store & Static Analysis (`v4.0.0`)**
  - Replaced legacy procedural session defaults and global synchronization in `inc/session.inc.php` (-430 LOC) with a typed `FirebirdWebAdmin\Core\SessionStore`.
  - Unified all 7 main pages and 4 auxiliary endpoints under Slim 4 `PageController` (`src/Controller/PageController.php`, `src/Pages/`) with clean extensionless routes (`/database`, `/sql`, `/tables`, `/data`, `/accessories`, `/users`, `/admin`, `/watchtable`, `/showblob`, `/showimage`, `/iframe_content`) alongside backwards-compatible 6-line `.php` entrypoints.
  - Migrated the panel chrome (`templates/partials/panel.html.twig`) and 11 core panels (`confirm`, `db_login`, `db_create`, `db_delete`, `db_meta`, `sql_enter`, `adm_server`, `adm_dbstat`, `tb_delete`, `dt_enter`, `dt_edit`) to auto-escaped Twig 3 templates (`templates/panels/*.html.twig`) backed by `PanelRenderer`, deleting the 10 obsolete PHP panel scripts.
  - Added strict PHPStan level 5 static analysis (`phpstan-src.neon`) on `src/` in CI alongside PHPUnit and Playwright E2E coverage across all extensionless Slim 4 routes.

---

## Phase 8 — Complete Twig 3 Panel Migration & Slim 4 RPC (`v4.1.0`+)

- [x] **Slim 4 XHR RPC Controller & Database/SQL/Data 100% Twig 3 (`v4.1.0`)**
  - Migrated `inc/xml_http_request_server.php` to `FirebirdWebAdmin\Controller\RpcController` (`/rpc` + legacy `/inc/xml_http_request_server.php`), bringing 100% of HTTP endpoints under Slim 4 PSR-15 middleware.
  - Migrated `sql_output`, `db_systable`, `dt_import`, `dt_export`, `tb_watch`, `tb_create`, `acc_udf`, and `acc_gen` to Twig 3 (`templates/panels/`), completing 100% Twig 3 coverage for the Database, SQL, and Data pages.
- [x] **Remaining Panels Migration & Legacy `panels/` Retirement (`v4.2.0`)**
  - Migrated all remaining 16 legacy panels (`tb_show`, `tb_modify`, `tb_dropfields`, `tb_droptables`, `tb_showselectable`, `acc_index`, `acc_domain`, `acc_trigger`, `acc_proc`, `acc_view`, `acc_exc`, `usr_user`, `usr_role`, `adm_backup`, `adm_restore`, `adm_gfix`) to Twig 3 (`templates/panels/`) via `AdminUserTablePanelRenderer` and `AccessoriesPanelRenderer`, deleted the `panels/` directory completely (35/35 panels now Twig 3), and verified all 35 templates compile cleanly in PHPUnit.

---

## Phase 9 — Core Metadata Extraction, Dead-Code Cleanup & PHPStan Level 8 (`v4.3.0`)

- [x] **Extract `FirebirdMetadata`, `IsqlRunner`, `PermissionPolicy` & Raise PHPStan to Level 8 (`v4.3.0`)**
  - Extracted Firebird server/type/charset/system-table metadata from `inc/firebird.inc.php` (-262 LOC) and `inc/functions.inc.php` (-109 LOC) into `FirebirdWebAdmin\Database\FirebirdMetadata`, `FirebirdWebAdmin\Database\IsqlRunner`, and `FirebirdWebAdmin\Core\PermissionPolicy`.
  - Removed obsolete unused legacy helpers (`get_tabmenu`, `get_php_version`, `get_open_panel_start`, `get_open_panel_end`, `js_javascript_file`, `get_context_variables`).
  - Raised PHPStan static analysis strictness on `src/` (`phpstan-src.neon`) from level 5 to **level 8** and added unit tests covering all extracted services.

---

## Phase 10 — Export, Form Builder & Row CRUD Service Extractions (`v4.4.0`)

- [x] **Extract `ExportConfig`, `HtmlFormBuilder` & `RowCrud` (`v4.4.0`)**
  - Extracted export configuration, validation, MIME mapping, and placeholder expansion from `inc/export.inc.php` into `FirebirdWebAdmin\Database\ExportConfig`.
  - Extracted null-safe, strictly HTML-escaped form widget builders from `inc/panel_elements.inc.php` into `FirebirdWebAdmin\View\HtmlFormBuilder` (eliminating PHP 8.x `htmlspecialchars(null)` deprecations and validating HTML attribute names).
  - Extracted parameterized `INSERT`/`UPDATE` SQL builders, default value parsing, and dependency formatting from `inc/functions.inc.php` into `FirebirdWebAdmin\Database\RowCrud`.

---

## Phase 11 — Twig 3 DataForm, PanelState & Live CRUD E2E (`v4.5.0`)

- [x] **Migrate `DataForm` to Twig 3, Extract `PanelState` & Add Live CRUD E2E (`v4.5.0`)**
  - Replaced raw HTML concatenation in `inc/DataForm.php` (-214 LOC) with `FirebirdWebAdmin\View\DataFormRenderer` + `templates/partials/data_form.html.twig`.
  - Extracted panel state & array helpers from `inc/array_functions.inc.php` and `inc/functions.inc.php` into `FirebirdWebAdmin\Core\PanelState`.
  - Added live Firebird table/row CRUD Playwright E2E test covering `/database`, `/sql`, `/tables`, `/data` (`dt_enter` + `data_form.html.twig`), `tb_watch`, and cleanup across Chromium, Firefox, and WebKit.

---

## Phase 12 — RequestInput, ColumnDiff, JsBuilder & Full Row CRUD E2E (`v4.6.0`)

- [x] **Extract `RequestInput`, `ColumnDiff`, `JsBuilder` & Expand Full CRUD E2E (`v4.6.0`)**
  - Extracted `FirebirdWebAdmin\Core\RequestInput`, `FirebirdWebAdmin\Database\ColumnDiff`, and `FirebirdWebAdmin\View\JsBuilder` (all PHPStan Level 8) from `inc/functions.inc.php` and `inc/javascript.inc.php`.
  - Expanded live Firebird Playwright E2E coverage to test full row Create, Watch, Edit (`dt_edit` + `RowCrud::buildUpdateStatement`), and Delete (`confirm.html.twig`) across Chromium, Firefox, and WebKit.

---

## Phase 13 — 100% Twig 3 Standalone Endpoints (`showblob`, `iframe_content`) & Settings E2E (`v4.7.0`)

- [x] **Migrate `showblob` & `iframe_content` to Twig 3, Extract `HexDumper` & `HttpHelper` (`v4.7.0`)**
  - Migrated `src/Pages/iframe_content.php` and `src/Pages/showblob.php` to auto-escaped Twig 3 templates (`templates/iframe_content.html.twig`, `templates/showblob.html.twig`), achieving 100% Twig 3 HTML rendering across all pages, panels, popups, and iframes.
  - Extracted `FirebirdWebAdmin\View\HexDumper` and `FirebirdWebAdmin\Core\HttpHelper` (PHPStan Level 8) and added live Playwright E2E coverage for User Settings language switching (`POST /settings.php`).

---

## Phase 14 — TableSchemaFilter, ErrorReporter & Live AJAX RPC / CSV Export E2E (`v4.8.0`)

- [x] **Extract `TableSchemaFilter`, `ErrorReporter` & Expand Live AJAX/Export E2E (`v4.8.0`)**
  - Extracted `FirebirdWebAdmin\Database\TableSchemaFilter` and `FirebirdWebAdmin\Core\ErrorReporter` (PHPStan Level 8) and cleaned up legacy `$GLOBALS['HTTP_SESSION_VAR']` in `inc/debug_funcs.inc.php`.
  - Fixed `{% block scripts %}` mismatch in `templates/page.html.twig` and added live Playwright E2E tests for CSRF-protected AJAX RPC panel folding (`RpcController` + `PanelController`) and live CSV export to screen (`dt_export` → `iframe_content.html.twig`) across Chromium, Firefox, and WebKit.

---

## Phase 15 — Static RPC JS Consolidation, ExportFormatter & Deep AJAX E2E (`v4.9.0`)

- [x] **Consolidate Static RPC JS, Extract `ExportFormatter` & Expand Live AJAX E2E (`v4.9.0`)**
  - Consolidated all static RPC and form-constraint JS helpers from `inc/javascript.inc.php` (-231 LOC) into static `js/miscellaneous.js`, shrinking inline `<script>` surface under strict pure-`'self'` CSP.
  - Extracted `FirebirdWebAdmin\Database\ExportFormatter` (PHPStan Level 8) from `inc/export.inc.php` and fixed `$GLOBALS['s_systable']` persistence in `src/Pages/rpc_handlers.php`.
  - Expanded live Playwright E2E coverage for System Tables AJAX filter RPC (`systable_filter_fields`), Table Details AJAX expand/collapse (`detail_view` / `detail_close`), and SQL Export format switch AJAX RPC + live SQL dump rendering (`data_export_format_options` + `ExportFormatter`).

---

## Phase 16 — WatchTableHelper, BLOB Viewer E2E & CI Actions Modernization (`v4.10.0`)

- [x] **Extract `WatchTableHelper`, Harden Watch Table & Expand Live BLOB/Sort E2E (`v4.10.0`)**
  - Extracted `FirebirdWebAdmin\Database\WatchTableHelper` (PHPStan Level 8) from `inc/handle_watchtable.inc.php` (-85 LOC), fixed undefined `$wt['columns']`, HTML-escaped `watchtable_column_options()`, and deleted dead `print_rows_sp()` / `wt_leave_columns()`.
  - Upgraded `actions/upload-artifact` to `v7` in `.github/workflows/playwright.yml` (removing Node.js 20 deprecation annotations).
  - Expanded live Playwright E2E coverage for Watch Table sorting (`watchtable.php?order=ID`) and Twig 3 `showblob.html.twig` text + `HexDumper` hex view across Chromium, Firefox, and WebKit.

---

## Phase 17 — SchemaObjectDdl & Live Accessories Lifecycle E2E (`v4.11.0`)

- [x] **Extract `SchemaObjectDdl`, Fix Domain/Index DDL Bugs & Add Accessories E2E (`v4.11.0`)**
  - Extracted `FirebirdWebAdmin\Database\SchemaObjectDdl` (PHPStan Level 8) for domain, index, exception, and generator DDL builders, delegating `inc/domains.inc.php`, `inc/indices.inc.php`, and `inc/exceptions.inc.php`.
  - Fixed 5 legacy bugs (`stristr === null` in domain `CHECK`, empty `ADD CHECK` on constraint drop, stray `</a>`/`>`, unquoted index rollback, and `isset` vs `!empty` on rollback `UNIQUE`).
  - Expanded live Playwright E2E coverage for the full Accessories Exception lifecycle (Create → List → Modify → Delete via Twig 3 `acc_exc.html.twig` & `confirm.html.twig`) across Chromium, Firefox, and WebKit.

---

## Phase 18 — Role/View/Trigger DDL Consolidation & Live Roles E2E (`v4.12.0`)

- [x] **Extend `SchemaObjectDdl` for Roles, Views & Triggers, Fix UI/PHP 8 Bugs & Add Roles E2E (`v4.12.0`)**
  - Extended `FirebirdWebAdmin\Database\SchemaObjectDdl` (PHPStan Level 8) with role, view, and trigger DDL builders & `RDB$TRIGGER_TYPE` bitmask decoders, delegating `inc/roles.inc.php`, `inc/views.inc.php`, and `inc/triggers.inc.php`.
  - Fixed hidden Create Role modal on empty databases (`templates/panels/usr_role.html.twig`), `sprintf()` `%` crash in `view_definition()`, `get_viewname()` parsing, unescaped `get_opened_view()`/`get_trigger_definition()`, and raw `die()` in `get_trigger_status()`.
  - Expanded live Playwright E2E coverage for the full Roles Management lifecycle on `/users` (Create via Bootstrap 5 modal → Grant `PUBLIC` → Revoke `PUBLIC` → Drop) across Chromium, Firefox, and WebKit.

---

## Phase 19 — Procedure/UDF DDL Consolidation, FK Hardening & Live View/Generator E2E (`v4.13.0`)

- [x] **Extend `SchemaObjectDdl` for Procedures & UDFs, Fix 7 Legacy Bugs & Add View/Generator E2E (`v4.13.0`)**
  - Extended `FirebirdWebAdmin\Database\SchemaObjectDdl` (PHPStan Level 8) with procedure and UDF DDL builders & formatters, delegating `inc/procedures.inc.php`, `inc/udfs.inc.php`, and generator create/drop in `src/Pages/accessories.php`.
  - Fixed Firebird 3/4/5 `drop_generator()` (`DROP GENERATOR` replacing forbidden `DELETE FROM RDB$GENERATORS`), `get_procedure_name()`, unescaped `procedure_parameters()` / `get_procedure_definition()` (+ missing `</tr>`), `fb_error()` argument order in `get_udfs()`, and PHP 8 `trim(null)` / unguarded `$s_fields` lookups in `inc/foreign_keys.inc.php`.
  - Expanded live Playwright E2E coverage for Accessories Generator (Create → Drop) and View (Create with `LIKE '%Twig%'` → AJAX `detail_view`/`detail_close` → Drop) lifecycles across Chromium, Firefox, and WebKit.

---

## Phase 20 — SystemTableHelper, Multi-Column Constraint & Edit-Row Hardening (`v4.14.0`)

- [x] **Extract `SystemTableHelper`, Fix Form/Constraint/Edit Bugs & Add System Table + Domain E2E (`v4.14.0`)**
  - Extracted `FirebirdWebAdmin\Database\SystemTableHelper` (PHPStan Level 8) from `inc/system_table.inc.php` (-67 LOC) and `inc/handle_editdata.inc.php`.
  - Fixed `get_datatype_definition()` echoing instead of returning HTML (restoring Create/Modify Domain & Table forms), boolean `notnull` handling in `SchemaObjectDdl::createDomain()`, `$cols = $cols++` no-op post-increment bugs and `trim(null)` in `inc/get_tables.inc.php`, `RDB$CHARACTER_SETS` typos in `systable_textblobs()`, and `strlen(null)` / `empty('0')` in `inc/handle_editdata.inc.php`.
  - Expanded live Playwright E2E coverage for System Tables live query execution (`RDB$RELATIONS`) and Accessories Domain Create (`CHECK > 0` → `VALUE > 0`) & Drop lifecycles across Chromium, Firefox, and WebKit.

---

## Phase 21 — TableAlterDdl, AdminServiceHelper & Modify Table / DB Stats E2E (`v4.15.0`)

- [x] **Extract `TableAlterDdl` & `AdminServiceHelper` and Add Modify Table / DB Stats E2E (`v4.15.0`)**
  - Extracted `FirebirdWebAdmin\Database\TableAlterDdl` (-125 LOC from `src/Pages/tables.php`) and `FirebirdWebAdmin\Database\AdminServiceHelper` (from `src/Pages/admin.php`), both analyzed at PHPStan Level 8.
  - Fixed `uq_del`/`column_fk_is_modified` `elseif` bug, `trim(null)` in `get_column_fk_defs()`, PSR-7 403 handling in `tables.php`, and HTML-escaping of `fb_lock_print` header output & restore error targets in `admin.php`.
  - Expanded live Playwright E2E coverage for Modify Table (`tb_modify` Add & Drop Column) and Admin Database Statistics (`adm_dbstat` header page iframe) across Chromium, Firefox, and WebKit.

---

## Phase 22 — CsvImportPlanner, SqlResultFormatter & Live CSV Import E2E (`v4.16.0`)

- [x] **Extract `CsvImportPlanner` & `SqlResultFormatter`, Fix CSV/Redirect Bugs & Add CSV Import E2E (`v4.16.0`)**
  - Extracted `FirebirdWebAdmin\Database\CsvImportPlanner` and `FirebirdWebAdmin\View\SqlResultFormatter` (PHPStan Level 8) from `src/Pages/data.php` and `src/Pages/sql.php`.
  - Fixed `RedirectValidator::safeTarget()` rejecting `data.php#dt_export` fragments and partial `$s_export` hydration in `data.php`, misaligned CSV import BLOB/nullable column indices, `empty('0')` on `dt_enter` VARCHAR inserts, unguarded `$_FILES['sql_file']`, raw `exit()` 403 under Slim 4, and added `COMPOSER_AUTH` in `.github/workflows/phpunit.yml`.
  - Expanded live Playwright E2E coverage for live CSV Import (`dt_import` + text BLOB) and `sql_output` Export redirect (`sql_export_0` → `dt_export`) across Chromium, Firefox, and WebKit.

---

## Phase 23 — DatabaseDdl, WatchTable Navigation, showimage PSR-7 & Create Table UI E2E (`v4.17.0`)

- [x] **Extract `DatabaseDdl`, Harden `watchtable`/`showimage` & Add Create/Delete Table UI E2E (`v4.17.0`)**
  - Extracted `FirebirdWebAdmin\Database\DatabaseDdl` and added `WatchTableHelper::applyNavigation()` / `toggleSort()` (PHPStan Level 8), delegating `src/Pages/database.php` and `src/Pages/watchtable.php`.
  - Fixed `$ALLOWED_DIRS` listing `.`/`..`/subdirs, removed redundant `db_connect()` leak in `watchtable.php`, and converted `showimage.php` 400/415 responses to clean PSR-7 responses with proper connection cleanup.
  - Expanded live Playwright E2E coverage for 2-step Create Table UI (`tb_create` + `checkColConstraint`), Delete Table (`tb_delete`), and Watch Table sort direction toggling across Chromium, Firefox, and WebKit.

---

## Phase 24 — IndexHelper, UserHelper & Live Index / User Management E2E (`v4.18.0`)

- [x] **Extract `IndexHelper` & `UserHelper`, Fix 7 Legacy Index/User Bugs & Add Live E2E (`v4.18.0`)**
  - Extracted `FirebirdWebAdmin\Database\IndexHelper` and `FirebirdWebAdmin\Database\UserHelper` (PHPStan Level 8) from `inc/indices.inc.php`, `src/Pages/accessories.php`, and `inc/users.inc.php`.
  - Fixed Firebird 3/4/5 `UFLAG=0` non-unique indices displaying as `Unique = Yes`, untrimmed multi-column `INAME` keys, `drop_index()` returning `true` on failure, `index_definition()` defaulting new indices to inactive & echoing directly, `fbird_service_detach()` handle leaks on user-service errors, unguarded `user.php` POST accesses, and `build_user_options(false)` unsetting index `0` when `SYSDBA` is absent.
  - Expanded live Playwright E2E coverage for Accessories Index lifecycle (Create → Sort → Modify → Delete) and Users Management lifecycle (Create → Modify → Delete) across Chromium, Firefox, and WebKit.
