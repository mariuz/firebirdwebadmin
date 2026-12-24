<?php
/**
 * PHPStan stubs for the Firebird PHP extension (ext-interbase / php-firebird)
 * and runtime configuration constants.
 */

if (!defined('SERVER_FAMILY')) {
    define('SERVER_FAMILY', 'FB');
}
if (!defined('SERVER_VERSION')) {
    define('SERVER_VERSION', 30);
}

// Transaction and fetch constants
if (!defined('IBASE_COMMITTED')) { define('IBASE_COMMITTED', 8); }
if (!defined('IBASE_NOWAIT')) { define('IBASE_NOWAIT', 256); }
if (!defined('IBASE_READ')) { define('IBASE_READ', 2); }
if (!defined('IBASE_WRITE')) { define('IBASE_WRITE', 4); }
if (!defined('IBASE_FETCH_BLOBS')) { define('IBASE_FETCH_BLOBS', 1); }
if (!defined('IBASE_TEXT')) { define('IBASE_TEXT', 1); }

// Service / status constants
if (!defined('IBASE_STS_DATA_PAGES')) { define('IBASE_STS_DATA_PAGES', 1); }
if (!defined('IBASE_STS_DB_LOG')) { define('IBASE_STS_DB_LOG', 2); }
if (!defined('IBASE_STS_HDR_PAGES')) { define('IBASE_STS_HDR_PAGES', 4); }
if (!defined('IBASE_STS_IDX_PAGES')) { define('IBASE_STS_IDX_PAGES', 8); }
if (!defined('IBASE_STS_SYS_RELATIONS')) { define('IBASE_STS_SYS_RELATIONS', 16); }
if (!defined('IBASE_SVC_GET_USERS')) { define('IBASE_SVC_GET_USERS', 68); }
if (!defined('IBASE_SVC_IMPLEMENTATION')) { define('IBASE_SVC_IMPLEMENTATION', 56); }
if (!defined('IBASE_SVC_SERVER_VERSION')) { define('IBASE_SVC_SERVER_VERSION', 55); }

// Backup constants
if (!defined('IBASE_BKP_IGNORE_CHECKSUMS')) { define('IBASE_BKP_IGNORE_CHECKSUMS', 1); }
if (!defined('IBASE_BKP_IGNORE_LIMBO')) { define('IBASE_BKP_IGNORE_LIMBO', 2); }
if (!defined('IBASE_BKP_METADATA_ONLY')) { define('IBASE_BKP_METADATA_ONLY', 4); }
if (!defined('IBASE_BKP_NO_GARBAGE_COLLECT')) { define('IBASE_BKP_NO_GARBAGE_COLLECT', 8); }
if (!defined('IBASE_BKP_OLD_DESCRIPTIONS')) { define('IBASE_BKP_OLD_DESCRIPTIONS', 16); }
if (!defined('IBASE_BKP_NON_TRANSPORTABLE')) { define('IBASE_BKP_NON_TRANSPORTABLE', 32); }
if (!defined('IBASE_BKP_CONVERT')) { define('IBASE_BKP_CONVERT', 64); }

// Restore constants
if (!defined('IBASE_RES_DEACTIVATE_IDX')) { define('IBASE_RES_DEACTIVATE_IDX', 256); }
if (!defined('IBASE_RES_NO_SHADOW')) { define('IBASE_RES_NO_SHADOW', 512); }
if (!defined('IBASE_RES_NO_VALIDITY')) { define('IBASE_RES_NO_VALIDITY', 1024); }
if (!defined('IBASE_RES_ONE_AT_A_TIME')) { define('IBASE_RES_ONE_AT_A_TIME', 2048); }
if (!defined('IBASE_RES_REPLACE')) { define('IBASE_RES_REPLACE', 4096); }
if (!defined('IBASE_RES_CREATE')) { define('IBASE_RES_CREATE', 8192); }
if (!defined('IBASE_RES_USE_ALL_SPACE')) { define('IBASE_RES_USE_ALL_SPACE', 16384); }

// Properties / maintenance constants
if (!defined('IBASE_PRP_ACCESS_MODE')) { define('IBASE_PRP_ACCESS_MODE', 13); }
if (!defined('IBASE_PRP_AM_READONLY')) { define('IBASE_PRP_AM_READONLY', 39); }
if (!defined('IBASE_PRP_AM_READWRITE')) { define('IBASE_PRP_AM_READWRITE', 40); }
if (!defined('IBASE_PRP_DB_ONLINE')) { define('IBASE_PRP_DB_ONLINE', 11); }
if (!defined('IBASE_PRP_DENY_NEW_ATTACHMENTS')) { define('IBASE_PRP_DENY_NEW_ATTACHMENTS', 9); }
if (!defined('IBASE_PRP_DENY_NEW_TRANSACTIONS')) { define('IBASE_PRP_DENY_NEW_TRANSACTIONS', 10); }
if (!defined('IBASE_PRP_PAGE_BUFFERS')) { define('IBASE_PRP_PAGE_BUFFERS', 5); }
if (!defined('IBASE_PRP_RES')) { define('IBASE_PRP_RES', 36); }
if (!defined('IBASE_PRP_RESERVE_SPACE')) { define('IBASE_PRP_RESERVE_SPACE', 11); }
if (!defined('IBASE_PRP_RES_USE_FULL')) { define('IBASE_PRP_RES_USE_FULL', 35); }
if (!defined('IBASE_PRP_SET_SQL_DIALECT')) { define('IBASE_PRP_SET_SQL_DIALECT', 14); }
if (!defined('IBASE_PRP_SHUTDOWN_DB')) { define('IBASE_PRP_SHUTDOWN_DB', 7); }
if (!defined('IBASE_PRP_SWEEP_INTERVAL')) { define('IBASE_PRP_SWEEP_INTERVAL', 6); }
if (!defined('IBASE_PRP_WM_ASYNC')) { define('IBASE_PRP_WM_ASYNC', 37); }
if (!defined('IBASE_PRP_WM_SYNC')) { define('IBASE_PRP_WM_SYNC', 38); }
if (!defined('IBASE_PRP_WRITE_MODE')) { define('IBASE_PRP_WRITE_MODE', 12); }

// Repair constants
if (!defined('IBASE_RPR_CHECK_DB')) { define('IBASE_RPR_CHECK_DB', 16); }
if (!defined('IBASE_RPR_FULL')) { define('IBASE_RPR_FULL', 128); }
if (!defined('IBASE_RPR_IGNORE_CHECKSUM')) { define('IBASE_RPR_IGNORE_CHECKSUM', 32); }
if (!defined('IBASE_RPR_MEND_DB')) { define('IBASE_RPR_MEND_DB', 4); }
if (!defined('IBASE_RPR_SWEEP_DB')) { define('IBASE_RPR_SWEEP_DB', 2); }
if (!defined('IBASE_RPR_VALIDATE_DB')) { define('IBASE_RPR_VALIDATE_DB', 1); }

if (!function_exists('fbird_connect')) {
    function fbird_connect(string $database = '', string $username = '', string $password = '', string $charset = '', int $buffers = 0, int $dialect = 0, string $role = '', int $sync = 0): mixed {}
    function fbird_close(mixed $connection_id = null): bool {}
    function fbird_drop_db(mixed $connection = null): bool {}
    function fbird_errmsg(): string|false {}
    function fbird_trans(mixed ...$args): mixed {}
    function fbird_commit(mixed $link_or_trans_identifier = null): bool {}
    function fbird_rollback(mixed $link_or_trans_identifier = null): bool {}
    function fbird_query(mixed ...$args): mixed {}
    function fbird_prepare(mixed ...$args): mixed {}
    function fbird_execute(mixed $query, mixed ...$bind_args): mixed {}
    function fbird_free_query(mixed $query): bool {}
    function fbird_free_result(mixed $result_identifier): bool {}
    function fbird_fetch_row(mixed $result_identifier, int $fetch_flag = 0): array|false {}
    function fbird_fetch_assoc(mixed $result, int $fetch_flag = 0): array|false {}
    function fbird_fetch_object(mixed $result_id, int $fetch_flag = 0): object|false {}
    function fbird_num_fields(mixed $result_id): int {}
    function fbird_field_info(mixed $result, int $field_number): array {}
    function fbird_blob_create(mixed $link_identifier = null): mixed {}
    function fbird_blob_add(mixed $blob_handle, string $data): void {}
    function fbird_blob_close(mixed $blob_handle): string|bool {}
    function fbird_blob_open(mixed ...$args): mixed {}
    function fbird_blob_get(mixed $blob_handle, int $len): string|false {}
    function fbird_blob_info(mixed ...$args): array {}
    function fbird_blob_import(mixed ...$args): string|false {}
    function fbird_service_attach(string $host, string $dba_username, string $dba_password): mixed {}
    function fbird_service_detach(mixed $service_handle): bool {}
    function fbird_server_info(mixed $service_handle, int $action): string|array|false {}
    function fbird_db_info(mixed $service_handle, string $db, int $action, int $argument = 0): string|false {}
    function fbird_backup(mixed $service_handle, string $source_db, string $dest_file, int $options = 0, bool $verbose = false): mixed {}
    function fbird_restore(mixed $service_handle, string $source_file, string $dest_db, int $options = 0, bool $verbose = false): mixed {}
    function fbird_maintain_db(mixed $service_handle, string $db, int $action, int $argument = 0): bool {}
    function fbird_add_user(mixed $service_handle, string $user_name, string $password, string $first_name = '', string $middle_name = '', string $last_name = ''): bool {}
    function fbird_modify_user(mixed $service_handle, string $user_name, string $password, string $first_name = '', string $middle_name = '', string $last_name = ''): bool {}
    function fbird_delete_user(mixed $service_handle, string $user_name): bool {}
    function fbird_get_client_major_version(): int {}
    function fbird_get_client_minor_version(): int {}
}
