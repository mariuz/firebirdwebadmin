<?php
// Purpose        compatibility facade delegating Firebird metadata to FirebirdWebAdmin\Database\FirebirdMetadata

use FirebirdWebAdmin\Database\FirebirdMetadata;

function get_preset_charsets($server_family = null, $server_version = null)
{
    return FirebirdMetadata::presetCharsets();
}

$fieldtypes = FirebirdMetadata::FIELD_TYPES;

function get_datatypes($server_family = null, $server_version = null)
{
    return FirebirdMetadata::datatypes();
}

function firebird_charset_to_php_encoding($fb_charset)
{
    return FirebirdMetadata::charsetToPhpEncoding($fb_charset !== null ? (string) $fb_charset : null);
}

$fk_actions = FirebirdMetadata::FK_ACTIONS;

$pagesizes = FirebirdMetadata::PAGE_SIZES;

$server_types = FirebirdMetadata::SERVER_TYPES;

function get_reserved_words($server_family = null, $server_version = null)
{
    return FirebirdMetadata::reservedWords();
}

function get_system_tables($server_family = null, $server_version = null)
{
    return FirebirdMetadata::systemTables();
}

// the RDB$OBJECT_TYPEs from the RDB$TYPES table
if (!defined('OT_RELATION')) {
    define('OT_RELATION', 0);
    define('OT_VIEW', 1);
    define('OT_TRIGGER', 2);
    define('OT_COMPUTED_FIELD', 3);
    define('OT_VALIDATION', 4);
    define('OT_PROCEDURE', 5);
    define('OT_EXPRESSION_INDEX', 6);
    define('OT_EXCEPTION', 7);
    define('OT_USER', 8);
    define('OT_FIELD', 9);
    define('OT_INDEX', 10);
    define('OT_DEPENDENT_COUNT', 11);
    define('OT_USER_GROUP', 12);
    define('OT_ROLE', 13);
    define('OT_GENERATOR', 14);
    define('OT_UDF', 15);
    define('OT_BLOB_FILTER', 16);
}
