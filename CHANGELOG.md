# ChangeLog

## Version 4.18.0 (24.12.2026)

* [architecture:] Extracted two more typed PSR-4 services analyzed at PHPStan Level 8:
  * `FirebirdWebAdmin\Database\IndexHelper` — Firebird index row normalization, sort allowlisting/toggling, segment normalization, modification diffing, and escaped Bootstrap 5 index table rendering (delegated from `inc/indices.inc.php` and `src/Pages/accessories.php`).
  * `FirebirdWebAdmin\Database\UserHelper` — user form parsing, create/modify validation, `IBASE_SVC_GET_USERS` normalization, and escaped Bootstrap 5 user form rendering (delegated from `inc/users.inc.php`).
* [bugfix:] Fixed 7 legacy index and user management bugs:
  * Fixed `get_indices()` (`inc/indices.inc.php`) checking untrimmed Firebird CHAR `INAME` keys and testing `isset($obj->UFLAG)` instead of `(int) $obj->UFLAG === 1` (which caused Firebird 3/4/5 non-unique indices with `UFLAG=0` to display as `Unique = Yes`), added `fbird_free_result()`, and fixed `fb_error()` arguments.
  * Fixed `drop_index()` returning `true` on SQL failure, `create_index()`/`modify_index()` leaving untrimmed segment/name whitespace or stale renamed `$indices` entries, `index_definition()` defaulting new indices to inactive and echoing instead of returning HTML (cleaned up `AccessoriesPanelRenderer`), and unvalidated `$_GET['order']` in `src/Pages/accessories.php`.
  * Fixed `fbird_service_detach()` resource leaks on failed `create_user()`, `modify_user()`, and `drop_user()` calls in `inc/users.inc.php`, surfaced `fbird_errmsg()`, and hardened unguarded `$_POST` / `$users` accesses and SYSDBA password checks in `src/Pages/user.php`.
  * Fixed `build_user_options(false)` (`inc/panel_elements.inc.php`) accidentally removing index `0` when `'SYSDBA'` was absent (`array_search()` returning `false`).
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **Accessories Index lifecycle** (Create active non-unique → verify `Active=Yes`/`Unique=No` → Sort → Modify to `Active=No`/`Unique=Yes` → Delete via `confirm_index`) and **Users Management lifecycle** (Create → Modify → Delete via `confirm_user`); added `testIndexHelperAndUserHelper()` in `ArchitectureTest`.

## Version 4.17.0 (24.12.2026)

* [architecture:] Extracted `FirebirdWebAdmin\Database\DatabaseDdl` (login form parsing with masked-password preservation & cache clamping, `CREATE DATABASE` SQL building with control-character validation, and safe `$ALLOWED_FILES`/`$ALLOWED_DIRS` discovery from `src/Pages/database.php`) and extended `FirebirdWebAdmin\Database\WatchTableHelper` with `applyNavigation()` and `toggleSort()` (delegated from `src/Pages/watchtable.php`), both analyzed at PHPStan Level 8.
* [bugfix:] Fixed 4 legacy bugs across database, watchtable, and image blob endpoints:
  * Fixed `$ALLOWED_DIRS` directory scanning in `src/Pages/database.php` including `.`, `..`, and subdirectories in `$dbfiles`, and HTML-escaped `$s_create_db` and unreadable directory names in status banners.
  * Removed redundant duplicate `db_connect()` call in `src/Pages/watchtable.php` (which leaked the connection already opened by `inc/script_start.inc.php`).
  * Converted all 400/415 error paths in `src/Pages/showimage.php` from raw `die()` to clean PSR-7 responses under Slim 4 and closed `$dbhandle` via `FirebirdConnection::close()`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **live 2-step Create Table UI (`tb_create` + `checkColConstraint` auto-checking `NotNull` + `TableAlterDdl`) & Delete Table (`tb_delete` + `confirm_table`)** on `/tables` and **Watch Table sort direction toggle (`ASC` → `DESC` → `ASC`)**; added `testDatabaseDdlAndWatchTableNavigation()` in `ArchitectureTest`.

## Version 4.16.0 (24.12.2026)

* [architecture:] Extracted two more typed PSR-4 services analyzed at PHPStan Level 8:
  * `FirebirdWebAdmin\Database\CsvImportPlanner` — builds column-aligned parameterized `INSERT` plans skipping binary BLOBs & computed columns and normalizes `fgetcsv()` rows (delegated from `src/Pages/data.php`).
  * `FirebirdWebAdmin\View\SqlResultFormatter` — renders escaped Bootstrap 5 SQL result tables and manages circular SQL history buffer pointers & persistence limits (delegated from `src/Pages/sql.php`).
* [bugfix:] Fixed 7 legacy CSV import, SQL export redirect, SQL page, and data entry bugs:
  * Fixed `RedirectValidator::safeTarget()` (`src/Security/RedirectValidator.php`) rejecting relative `.php#fragment` URLs (such as `data.php#dt_export` from `sql_output`'s Export button) and fixed `src/Pages/data.php` failing to hydrate `get_export_defaults()` when `$s_export` was partially pre-populated with only `source` from `sql.php` — both caught directly by the new `sql_export_0` Playwright E2E test.
  * Fixed misaligned `$blob_fields` / `$null_fields` indices in CSV import (`src/Pages/data.php`) when tables contain binary BLOBs or computed columns, guarded empty CSV lines & missing columns, and HTML-escaped `$itable` in the import summary message.
  * Fixed `empty('0')` coercing `'0'` VARCHAR values to `NULL` during row insertion (`dt_enter` in `src/Pages/data.php`) by delegating to `SystemTableHelper::normalizeScalarEditValue()`.
  * Guarded `$_FILES['sql_file']['tmp_name']` and replaced raw `exit()` on unauthorized `sql_run` in `src/Pages/sql.php` with a clean PSR-7 HTTP 403 response under Slim 4.
* [ci:] Configured `COMPOSER_AUTH` with `${{ secrets.GITHUB_TOKEN }}` in `.github/workflows/phpunit.yml` to prevent transient GitHub `codeload.github.com` HTTP 429 rate-limit failures during Composer installs.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **live CSV Import (`dt_import` uploading an in-memory CSV with text BLOB → verified in Watch Table)** and **SQL Output Export redirect (`sql_export_0` → `/data#dt_export` with query prefilled)**; added `testCsvImportPlannerAndSqlResultFormatter()` in `ArchitectureTest`.

## Version 4.15.0 (24.12.2026)

* [architecture:] Extracted two more typed PSR-4 services analyzed at PHPStan Level 8:
  * `FirebirdWebAdmin\Database\TableAlterDdl` — pure `CREATE TABLE`, `ALTER TABLE ADD/DROP/MODIFY COLUMN`, and reserved-keyword checking (delegated from `src/Pages/tables.php`, -125 LOC).
  * `FirebirdWebAdmin\Database\AdminServiceHelper` — backup path sanitization, `gbak` backup/restore flag bitmasks, database path formatting, and HTML-escaped `fb_lock_print` output parsers (delegated from `src/Pages/admin.php`).
* [bugfix:] Fixed 4 legacy bugs in `src/Pages/tables.php` and `src/Pages/admin.php`:
  * Fixed `elseif (column_fk_is_modified(...))` in `tb_modcol_doit` being skipped whenever `uq_del` was checked, guarded `trim(null)` in `get_column_fk_defs()`, and returned PSR-7 HTTP 403 cleanly instead of raw `die('Forbidden')` under Slim 4.
  * HTML-escaped `fb_lock_print` `$lock_header` lines and `$s_restore['target']` error output in `src/Pages/admin.php`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **Modify Table (`tb_modify`: Add Column `EXTRA_COL` → Drop Column via `confirm_column`)** on `/tables` and **live Database Statistics (`adm_dbstat`: `header page` → Twig 3 `iframe_content.html.twig`)** on `/admin`; added `testTableAlterDdlAndAdminServiceHelper()` in `ArchitectureTest`.

## Version 4.14.0 (24.12.2026)

* [architecture:] Extracted `FirebirdWebAdmin\Database\SystemTableHelper` (system-table parameterized `SELECT` query builder, text-BLOB metadata map, escaped BLOB `WHERE` clause builder, and scalar edit-row value normalizer from `inc/system_table.inc.php` and `inc/handle_editdata.inc.php`, -67 LOC in `inc/system_table.inc.php`), analyzed at PHPStan Level 8.
* [bugfix:] Fixed 8 legacy PHP 8, Twig rendering, and schema metadata bugs:
  * Fixed `get_datatype_definition()` (`inc/panel_elements.inc.php`) calling `echo $html` instead of `return $html`, which rendered datatype inputs outside `<form>` on Create/Modify Domain, Create Table, and Modify Table panels — caught directly by the new live Domain Playwright E2E test; also fixed boolean `notnull` handling in `SchemaObjectDdl::createDomain()` and `get_domain_constraint()`.
  * Fixed 3 no-op post-increment bugs (`$cols = $cols++` → `$cols + 1`) in `inc/get_tables.inc.php` so multi-column `PRIMARY KEY`, `UNIQUE`, and `FOREIGN KEY` constraints report accurate column counts, and guarded `LEFT JOIN` `trim(null)` PHP 8 deprecations.
  * Fixed `RDB$DESCRIPTON` → `RDB$DESCRIPTION` and `RDB$RDB$CHARACTER_SET_NAME` → `RDB$CHARACTER_SET_NAME` typos, empty-table guards, `&amp;` escaping, and `trim(null)` in `inc/system_table.inc.php`.
  * Fixed `strlen(null)` PHP 8 deprecation, `empty('0')` coercing `'0'` VARCHAR edits to `NULL`, and unguarded `$s_edit_where[$instance]` lookups in `inc/handle_editdata.inc.php`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **live System Tables query execution** (`RDB$RELATIONS` with `db_sysdata` → `#systable` renders `RDB$DATABASE`) and the **Accessories Domain lifecycle** (Create `INTEGER NOT NULL CHECK (> 0)` verifying `VALUE > 0` → Drop via `confirm_domain`); added `testSystemTableHelper()` in `ArchitectureTest`.

## Version 4.13.0 (24.12.2026)

* [architecture:] Extended `FirebirdWebAdmin\Database\SchemaObjectDdl` (PHPStan Level 8) with stored-procedure and UDF DDL helpers (`extractProcedureName`, `buildProcedureScript`, `dropProcedure`, `formatProcedureInputParams`, `formatProcedureReturnParams`, `buildModifyProcedureSource`, `dropUdf`, `formatUdfTypeSize`), delegating `inc/procedures.inc.php`, `inc/udfs.inc.php`, and generator creation in `src/Pages/accessories.php`.
* [bugfix:] Fixed 7 legacy Firebird 3+, XSS, HTML, and PHP 8 bugs across generators, procedures, UDFs, and foreign-key helpers:
  * Fixed `drop_generator()` (`src/Pages/accessories.php`) which ran legacy InterBase 6 `DELETE FROM RDB$GENERATORS` (forbidden on Firebird 3/4/5) to use standard `DROP GENERATOR` via `SchemaObjectDdl::dropGenerator()` — caught directly by the new live Generator Playwright E2E test; also removed a stray `<br>\n>` in `$fb_error`.
  * Fixed `get_procedure_name()` (`inc/procedures.inc.php`) to handle `CREATE OR ALTER PROCEDURE`, `RECREATE PROCEDURE`, `ALTER PROCEDURE`, quoted identifiers, and parameter lists.
  * HTML-escaped parameter metadata in `procedure_parameters()`, escaped `$title` and switched `htmlentities()` to UTF-8 `htmlspecialchars()` in `get_procedure_definition()`, and closed the missing `</tr>` before `</table>`.
  * Fixed wrong `fb_error($sql)` argument order in `get_udfs()` (`inc/udfs.inc.php`) to `fb_error(__FILE__, __LINE__, $sql)`.
  * Guarded `trim(null)` PHP 8 deprecations in `get_fk_lookups_data()` and unguarded `$GLOBALS['s_fields'][$tablename]` access in `have_fk()` (`inc/foreign_keys.inc.php`).
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **Accessories Generator lifecycle** (Create with start value `42` → Drop via `confirm_generator`) and **Accessories View lifecycle** (Create View with `LIKE '%Twig%'` → live AJAX `detail_view`/`detail_close` → Drop via `confirm_view`); expanded `testSchemaObjectDdl()` in `ArchitectureTest`.

## Version 4.12.0 (24.12.2026)

* [architecture:] Extended `FirebirdWebAdmin\Database\SchemaObjectDdl` (PHPStan Level 8) with pure Firebird DDL builders and bitmask decoders for **Roles** (`createRole`, `dropRole`, `grantRole`, `revokeRole`), **Views** (`extractViewName`, `buildCreateView`, `dropView`), and **Triggers** (`buildCreateTriggerScript`, `buildModifyTriggerScript`, `dropTrigger`, `decodeTriggerPhase`, `decodeTriggerEvents`, `decodeTriggerStatus`), delegating `inc/roles.inc.php`, `inc/views.inc.php`, and `inc/triggers.inc.php`.
* [bugfix:] Fixed 5 legacy UI, XSS, and PHP 8 bugs:
  * Moved the **Create Role** button and `#createRoleModal` outside `{% if roles is not empty %}` in `templates/panels/usr_role.html.twig` so users can create the first role on a fresh database.
  * Fixed PHP 8 `ValueError` crash in `view_definition()` (`inc/views.inc.php`) whenever SQL view source contained `%` (e.g. `LIKE '%foo%'`) due to interpolating user SQL into `sprintf()`.
  * Fixed `get_viewname()` to handle `CREATE OR ALTER VIEW`, `RECREATE VIEW`, quoted identifiers, column lists (`VIEW name(col)`), and leading whitespace.
  * HTML-escaped column metadata in `get_opened_view()` (fixing swapped `</tr></td>` tags) and `$title` in `get_trigger_definition()`, and removed raw `die()` in `get_trigger_status()`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for the full **Roles Management lifecycle** on `/users` (Create Role via Bootstrap 5 modal → `GRANT ... TO PUBLIC` → `REVOKE ... FROM PUBLIC` → `DROP ROLE`); expanded `testSchemaObjectDdl()` in `ArchitectureTest` for roles, views, and triggers.

## Version 4.11.0 (24.12.2026)

* [architecture:] Extracted `FirebirdWebAdmin\Database\SchemaObjectDdl` (pure Firebird DDL builders for domains, indices, exceptions, and generators from `inc/domains.inc.php`, `inc/indices.inc.php`, and `inc/exceptions.inc.php`), analyzed at PHPStan Level 8.
* [bugfix:] Fixed 5 legacy DDL & markup bugs across domain/index helpers:
  * `create_domain()` checked `stristr(...) === null` (which was always `false`), preventing automatic `VALUE` prefixing in `CHECK` constraints.
  * `modify_domain()` emitted invalid `ALTER DOMAIN ... ADD CHECK ` when dropping an existing check constraint, and appended a stray `>` to `$fb_error`.
  * `get_domain_table()` had a stray closing `</a>` inside the Type table header.
  * `modify_index()` used unquoted identifiers on drop/rollback and `isset($indices[$iname]['uniq'])` instead of `!empty(...)` (forcing non-unique indices to recreate as `UNIQUE` on rollback).
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for the full **Accessories Exception lifecycle** (`CREATE EXCEPTION` → list → `ALTER EXCEPTION` → `DROP EXCEPTION` via Twig 3 `acc_exc.html.twig` & `confirm.html.twig`); added `SchemaObjectDdl` unit tests in `ArchitectureTest`.

## Version 4.10.0 (24.12.2026)

* [architecture:] Extracted `FirebirdWebAdmin\Database\WatchTableHelper` (column selection, BLOB defaults, key `WHERE` clause building, paginated `SELECT ... ROWS` query construction, pagination math, and primary-key enforcement from `inc/handle_watchtable.inc.php`, -85 LOC), analyzed at PHPStan Level 8.
* [bugfix:] Fixed undefined `$wt['columns']` variable bug (should be `$s_wt['columns']`) during primary-key column enforcement in `inc/handle_watchtable.inc.php`, HTML-escaped column names in `watchtable_column_options()`, and removed dead InterBase 6 `print_rows_sp()` and obsolete `wt_leave_columns()` functions.
* [ci:] Upgraded `actions/upload-artifact` from `v4` to `v7` in `.github/workflows/playwright.yml`, eliminating Node.js 20 deprecation warnings in GitHub Actions.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **Watch Table column sorting** (`watchtable.php?order=ID`) and **live BLOB popup rendering via Twig 3 `showblob.html.twig`** (both Text mode and POST-switched Hex dump mode via `HexDumper`); added `WatchTableHelper` unit tests in `ArchitectureTest`.

## Version 4.9.0 (23.12.2026)

* [architecture:] Consolidated all static RPC and form constraint JavaScript helpers (`checkColConstraint`, `requestClosedPanel`, `requestDetail`, `closeDetail`, `requestColumnConfigForm`, `getFilterFields`, `getFilterValues`, `requestTableColumns`, `requestSqlBuffer`, `putSqlBuffer`, `replaceExportFormatOptions`, `setExportTarget`, `setExportSource`, `requestCommentArea`) into static cacheable `js/miscellaneous.js`, shrinking `inc/javascript.inc.php` by 231 LOC, removing duplicate `requestFKValues`, and reducing inline `<script>` surface across all pages under strict pure-`'self'` CSP.
* [architecture:] Extracted `FirebirdWebAdmin\Database\ExportFormatter` (CSV/SQL value & row formatting, quoted SQL column lists, safe multi-line SQL dump headers, BLOB/computed-aware `SELECT` query building, and export filename formatting from `inc/export.inc.php`), analyzed at PHPStan Level 8.
* [bugfix:] Fixed local-variable shadowing of `$s_systable` in `systable_filter_fields()` and `systable_filter_values()` (`src/Pages/rpc_handlers.php`) so AJAX-selected system table filter state persists to `$_SESSION['s_systable']`; removed dead `js_jsrs_refresh_systable()` block in `src/Pages/database.php`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit for **System Tables AJAX filter RPC** (`RDB$RELATIONS` → `systable_filter_fields`), **Table Details AJAX expand/collapse** (`detail_view` / `detail_close`), and **SQL Export format switch AJAX RPC + live SQL dump rendering** (`data_export_format_options` + `ExportFormatter`); added unit tests for `ExportFormatter` and static RPC JS helpers in `ArchitectureTest`.

## Version 4.8.0 (22.12.2026)

* [architecture:] Extracted `FirebirdWebAdmin\Database\TableSchemaFilter` (table/view/privilege filtering, column extraction, BLOB detection, charset/collation extraction from `inc/panel_elements.inc.php` and `inc/functions.inc.php`) and `FirebirdWebAdmin\Core\ErrorReporter` (error filtering, logging, and HTML-escaped alert formatting from `inc/functions.inc.php`), both analyzed at PHPStan Level 8.
* [bugfix:] Fixed Twig block name mismatch in `templates/page.html.twig` (`{% block scripts %}` matching `templates/layout.html.twig`) that prevented CSP-nonce-protected footer scripts (`php_csrf_token`, `php_xml_http_request_server_url`, `requestClosedPanel()`, and per-panel `$js_stack` RPC helpers) from rendering since v4.0.0 — caught by the new live AJAX RPC Playwright E2E test; also fixed an unclosed `<td>` in `get_closed_panel()` and removed the unused second parameter from `requestClosedPanel()`.
* [cleanup:] Replaced the obsolete PHP 4 `$GLOBALS['HTTP_SESSION_VAR']` reference in `inc/debug_funcs.inc.php` with `$_SESSION`.
* [testing:] Expanded live Playwright E2E coverage across Chromium, Firefox, and WebKit to exercise **live CSRF-protected POST AJAX RPC panel folding** (`data-action="close-panel"` → `fetch` → Slim 4 `RpcController` → DOM update without reload → reopen via `PanelController`) and **live CSV Export to Screen** rendering through Twig 3 `templates/iframe_content.html.twig`; expanded `ArchitectureTest` for `TableSchemaFilter` and `ErrorReporter`.

## Version 4.7.0 (22.12.2026)

* [architecture:] Migrated the final standalone HTML endpoints (`src/Pages/iframe_content.php` and `src/Pages/showblob.php`) to auto-escaped **Twig 3** templates (`templates/iframe_content.html.twig`, `templates/showblob.html.twig`) — achieving **100% Twig 3 HTML page, popup, iframe, and panel rendering** across the entire application.
* [architecture:] Extracted `FirebirdWebAdmin\View\HexDumper` (structured binary hex-viewer rows for `showblob.html.twig`) and `FirebirdWebAdmin\Core\HttpHelper` (download headers, standalone Bootstrap 5 HTML head, and escaped Firebird error formatting), both analyzed at PHPStan Level 8.
* [bugfix:] Fixed an unclosed `<table>` typo, unguarded `$s_wt['blob_as'][$col]` access, and non-PSR-7 `die()` 400 responses in `src/Pages/showblob.php`.
* [testing:] Added live Playwright E2E coverage for switching UI language via the Bootstrap 5 User Settings modal (`POST /settings.php` → Slim 4 `SettingsController` → German → English) across Chromium, Firefox, and WebKit, plus unit tests for `HexDumper`, `HttpHelper`, `iframe_content.html.twig`, and `showblob.html.twig` in `ArchitectureTest`.

## Version 4.6.0 (22.12.2026)

* [architecture:] Extracted three more typed PSR-4 services analyzed at PHPStan Level 8:
  * `FirebirdWebAdmin\Core\RequestInput` — safe request parameter extraction with explicit superglobal allowlisting (`POST`/`GET`/`COOKIE`), replacing `get_request_data()` in `inc/functions.inc.php`.
  * `FirebirdWebAdmin\Database\ColumnDiff` — null-safe POST column/datatype form parsing and datatype/FK modification detection (`save_coldef()`, `save_datatype()`, `datatype_is_modified()`, `column_fk_is_modified()`, -67 LOC from `inc/functions.inc.php`).
  * `FirebirdWebAdmin\View\JsBuilder` — CSP-nonce-protected inline script and JSON-encoded JS variable builder with identifier validation (delegated from `inc/javascript.inc.php`).
* [testing:] Expanded the live Firebird CRUD Playwright E2E test to cover the **complete row lifecycle** (**Create Table → Show Tables → Insert Row (`dt_enter` + `data_form.html.twig`) → Watch Table → Edit Row (`watchtable` + `dt_edit` + `RowCrud::buildUpdateStatement`) → Delete Row (`watchtable` + `confirm.html.twig`) → Drop Table**) across Chromium, Firefox, and WebKit; expanded `ArchitectureTest` for `RequestInput`, `ColumnDiff`, and `JsBuilder`.

## Version 4.5.0 (22.12.2026)

* [architecture:] Migrated `inc/DataForm.php` (-214 LOC) from raw HTML string concatenation to an auto-escaped **Twig 3** partial (`templates/partials/data_form.html.twig`) backed by `FirebirdWebAdmin\View\DataFormRenderer`, fixing unguarded `$s_wt['blob_as']` array lookups and URL-encoding BLOB query parameters.
* [architecture:] Extracted panel list, ordering, title, and password-mask helpers from `inc/array_functions.inc.php` and `inc/functions.inc.php` into `FirebirdWebAdmin\Core\PanelState` (PHPStan Level 8).
* [bugfix:] Removed stale `new markableWatchtable(...)` JavaScript emission from `inc/handle_watchtable.inc.php` that caused a runtime `ReferenceError` on Watch Table renders since `markableFbwaTable` was removed in v3.4.1 (caught by the new live CRUD Playwright E2E test).
* [testing:] Added a live parallel-safe **Firebird Table & Row CRUD Playwright E2E test** exercising extensionless Slim 4 routes (`/database`, `/sql`, `/tables`, `/data`), `RECREATE TABLE`, Twig 3 `tb_show`, `dt_enter` + `data_form.html.twig` + `RowCrud`, `tb_watch`, and `DROP TABLE` across Chromium, Firefox, and WebKit; expanded `ArchitectureTest` for `DataFormRenderer` and `PanelState`.

## Version 4.4.0 (22.12.2026)

* [architecture:] Extracted three more core PSR-4 services analyzed at PHPStan level 8:
  * `FirebirdWebAdmin\Database\ExportConfig` (replaces procedural defaults, validation, suffix rewriting, MIME mapping, escape-sequence handling, and placeholder expansion in `inc/export.inc.php`, -70 LOC).
  * `FirebirdWebAdmin\View\HtmlFormBuilder` (replaces form widget helpers in `inc/panel_elements.inc.php` with null-safe, PHP 8.3–8.6 deprecation-free, strictly HTML-escaped Bootstrap 5 inputs & attribute-name validation).
  * `FirebirdWebAdmin\Database\RowCrud` (extracts parameterized `INSERT`/`UPDATE` SQL builders, field default extraction, and escaped dependency formatting from `inc/functions.inc.php`).
* [testing:] Expanded `ArchitectureTest` with unit tests covering `ExportConfig`, `HtmlFormBuilder`, and `RowCrud`.

## Version 4.3.0 (22.12.2026)

* [architecture:] Extracted Firebird metadata catalog (`src/Database/FirebirdMetadata.php`), `isql-fb` execution (`src/Database/IsqlRunner.php`), and panel authorization policy (`src/Core/PermissionPolicy.php`) from `inc/firebird.inc.php` (-262 LOC) and `inc/functions.inc.php` (-109 LOC).
* [cleanup:] Removed dead legacy functions (`get_tabmenu()`, `get_php_version()`, `get_open_panel_start()`, `get_open_panel_end()`, `js_javascript_file()`, `get_context_variables()`) across `inc/`.
* [quality:] Raised PHPStan static analysis strictness on `src/` (`phpstan-src.neon`) from **level 5 → level 8** and expanded `ArchitectureTest` coverage for `FirebirdMetadata`, `IsqlRunner`, and `PermissionPolicy`.

## Version 4.2.0 (21.12.2026)

* [architecture:] Completed **100% Twig 3 panel migration** across all 35 application panels by migrating the remaining 16 panels (`tb_show`, `tb_showselectable`, `tb_dropfields`, `tb_droptables`, `tb_modify`, `usr_user`, `usr_role`, `adm_backup`, `adm_restore`, `adm_gfix`, `acc_index`, `acc_domain`, `acc_exc`, `acc_trigger`, `acc_proc`, `acc_view`) to auto-escaped Twig 3 templates under `templates/panels/` via modular `AdminUserTablePanelRenderer` and `AccessoriesPanelRenderer` classes.
* [architecture:] Retired and deleted the legacy `panels/` directory completely and removed the legacy PHP panel include fallback from `inc/script_end.inc.php`.
* [bugfix:] Fixed several long-standing legacy template bugs uncovered during migration: `$s_gfix['_shutdown']` typo in `adm_gfix`, misspelled `btn-deafult` class in `acc_view`, stray `</row>` tag in `tb_showselectable`, unclosed `input-group` in `tb_dropfields`, Bootstrap 3 `input-group-addon` → Bootstrap 5 `input-group-text` in `adm_backup`/`adm_restore`, and `user_definition()` `$modify` flag placement in `usr_user`.
* [testing:] Added Twig 3 compilation verification across all 35 panel templates in `ArchitectureTest` and verified complete retirement of legacy `panels/` and `views/` directories in `SecurityTest`.

## Version 4.1.0 (21.12.2026)

* [architecture:] Migrated the XHR RPC server (`inc/xml_http_request_server.php`) to Slim 4 `RpcController` (`src/Controller/RpcController.php`, `src/Pages/rpc_handlers.php`) supporting both `/rpc` and legacy `/inc/xml_http_request_server.php` behind PSR-15 security headers & CSRF middleware, completing 100% Slim 4 coverage across all HTTP endpoints.
* [architecture:] Migrated 8 more panels (`sql_output`, `db_systable`, `dt_import`, `dt_export`, `tb_watch`, `tb_create`, `acc_udf`, `acc_gen`) to auto-escaped Twig 3 templates under `templates/panels/` and deleted their legacy PHP panel scripts — completing **100% Twig 3 migration for the Database, SQL, and Data pages** (19 panels total).
* [bugfix:] Fixed `tb_watch` configuration panel initializing `tb_watch_tblob_inline` from `$s_wt['tblob_inline']` instead of `$s_wt['delete']`, and cleaned up duplicate `class` / `for` attributes in `tb_watch`, `tb_create`, and `acc_gen`.
* [testing:] Expanded PHPUnit (`ArchitectureTest`) and Playwright E2E coverage for `/rpc`, `/inc/xml_http_request_server.php`, and the newly migrated Twig 3 panels.

## Version 4.0.0 (21.12.2026)

* [architecture:] Rearchitected FirebirdWebAdmin onto **Slim 4** + **Twig 3** + PSR-4 `FirebirdWebAdmin\` (`src/`), converting all 15 root PHP entrypoints into uniform 6-line Slim 4 front-controller entrypoints supporting both clean extensionless routes (`/health`, `/database`, `/sql`, `/tables`, `/data`, `/accessories`, `/users`, `/admin`, `/logout`, `/settings`, `/panel/toggle`) and legacy `.php` URLs.
* [architecture:] Extracted monolith logic from `inc/functions.inc.php` (-834 LOC) and `inc/session.inc.php` (-430 LOC) into cohesive PSR-4 classes across `src/Security/` (`Csrf`, `Csp`, `Identifiers`, `WhereParser`, `SqlGuard`, `PathPolicy`, `ProcessRunner`, `RedirectValidator`), `src/Database/` (`Charset`, `SqlSplitter`, `DdlBuilder`, `CsvSanitizer`, `FirebirdConnection`), `src/Core/` (`CustomizationCookie`, `LanguageRegistry`, `SessionManager`, `SessionStore`), `src/Middleware/` (`SecurityHeadersMiddleware`, `CsrfMiddleware`, `SessionMiddleware`), `src/Controller/` (`HealthController`, `AuthController`, `SettingsController`, `PanelController`, `PageController`), and `src/View/` (`TwigFactory`, `PageRenderer`, `PanelRenderer`, `UiHelper`).
* [architecture:] Migrated the entire page shell (`templates/layout.html.twig`, `templates/page.html.twig`, `templates/partials/{navbar,alerts,footer,settings_modal,panel}.html.twig`) and 11 core panels (`templates/panels/{confirm,db_login,db_create,db_delete,db_meta,sql_enter,adm_server,adm_dbstat,tb_delete,dt_enter,dt_edit}.html.twig`) to auto-escaped Twig 3 templates, deleting obsolete `views/`, `index.html`, `panels/info.php`, and 10 legacy PHP panels.
* [enhancement:] Added PHPStan static analysis in CI (`phpstan.neon` + strict `level: 5` in `phpstan-src.neon`), added `docs/screenshots/` to `README.md`, optimized CI workflow concurrency, updated Docker/Compose to bundle Composer runtime dependencies, and blocked direct HTTP access to `src/` and `templates/` in `.htaccess`.
* [testing:] Expanded PHPUnit (`ArchitectureTest`, `SecurityTest`) and Playwright E2E coverage across Slim 4 controllers, middleware, extensionless routes, Twig 3 rendering, and security regressions.

## Version 3.7.0 (21.12.2026)

* [security:] Bundled all frontend assets locally under `assets/lib/` and locked down `Content-Security-Policy` to pure `'self'` + per-request script nonces with zero external CDN runtime dependencies (`CWE-829`), making FirebirdWebAdmin 100% air-gapped/offline ready.
* [enhancement:] Upgraded UI from Bootstrap 3.4.1 + jQuery to **Bootstrap 5.3.3** (`bootstrap.bundle.min.js`), removed jQuery completely, refactored `js/miscellaneous.js` to vanilla DOM, replaced legacy Glyphicons fonts with crisp inline SVG icons (`fbwa_icon()`), and modernized the navbar, modals, alerts, cards, buttons, and forms across `views/`, `panels/`, and `inc/`.
* [bugfix:] Fixed Bootstrap 5 User Settings modal stacking-context placement in `views/footer.php` and replaced deprecated PHP 8.5 `(boolean)` casts with canonical `(bool)` across `inc/export.inc.php`, `tables.php`, and `admin.php`.
* [enhancement:] Expanded Playwright E2E tests across all 7 pages, settings modal, SQL Clear/SET TERM/BLOB flow, logout, and security headers/CSP/CSRF checks, with automated full-page screenshots uploaded as CI artifacts, and expanded PHPUnit coverage to 42 tests / 600+ assertions.

## Version 3.6.0 (21.12.2026)

* [security:] Enforced strict per-request nonce-based `Content-Security-Policy` (`script-src 'self' 'nonce-...'`, removing `'unsafe-inline'`, adding `base-uri 'self'`, `form-action 'self'`, `object-src 'none'`) and migrated all inline `onClick`/`onChange` attributes and `javascript:` URIs to `data-action` attributes with central event delegation in `js/miscellaneous.js`.
* [security:] Added verified SHA-384 Subresource Integrity (`integrity` + `crossorigin="anonymous"`) to all Bootstrap, jQuery, and CodeMirror CDN assets, removed legacy IE8 shims (`oss.maxcdn.com`), and enabled Apache `mod_headers` (`Header setifempty`) in `.htaccess` and Docker so static responses receive baseline security headers without duplicating PHP headers.
* [security:] Added direct-access guards (`if (!defined('VERSION'))`) across all 39 internal `panels/*.php` and `views/*.php` templates (`CWE-425`).
* [security:] Migrated `inc/xml_http_request_server.php` and `js/miscellaneous.js` (`doRequest`, `requestFKValues`) from GET to CSRF-protected POST (`X-CSRF-Token`), replaced `md5(uniqid(...))` iframe job keys with `bin2hex(random_bytes(16))`, and re-verified `have_panel_permissions()` in `iframe_content.php`.
* [security:] Migrated customization cookies (`set_customize_cookie` / `set_customize_settings`) from custom `\n`/`|`/`#` delimiters (v3) to schema-validated JSON (v4), also fixing the legacy field-offset mismatch.
* [security:] Hardened DDL builders (`build_coldef`, `build_datatype`, `tables.php`, `inc/domains.inc.php`, `inc/triggers.inc.php`), neutralized CSV formula injection (`CWE-1236`) in `inc/export.inc.php`, removed legacy `with`/`eval` from `js_checkColConstraint()`, and fixed a literal `csrf_field()` bug in `panels/tb_show.php`.
* [enhancement:] Expanded PHPUnit (`tests/Unit/SecurityTest.php`, 41 tests / 459 assertions) and Playwright E2E security regression coverage (`tests/e2e/example.spec.js`), and updated CI dependencies (`@playwright/test` 1.66.0, `actions/checkout` v7, `actions/setup-node` v7, `github/codeql-action` v4).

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
