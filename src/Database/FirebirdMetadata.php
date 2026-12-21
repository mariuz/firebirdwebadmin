<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Typed Firebird server metadata catalog (charsets, datatypes, reserved words,
 * system tables, server version parsing, and type formatting).
 */
final class FirebirdMetadata
{
    /** @var array<int, string> */
    public const FIELD_TYPES = [
        7 => 'SMALLINT',
        8 => 'INTEGER',
        9 => 'QUAD',
        10 => 'FLOAT',
        11 => 'D_FLOAT',
        12 => 'DATE',
        13 => 'TIME',
        14 => 'CHAR',
        16 => 'INT64',
        23 => 'BOOLEAN',
        24 => 'DECFLOAT(16)',
        25 => 'DECFLOAT(34)',
        26 => 'INT128',
        27 => 'DOUBLE',
        28 => 'TIME WITH TIME ZONE',
        29 => 'TIMESTAMP WITH TIME ZONE',
        35 => 'TIMESTAMP',
        37 => 'VARCHAR',
        40 => 'CSTRING',
        261 => 'BLOB',
    ];

    /** @var array<int, string> */
    public const DATATYPES = [
        7 => 'SMALLINT',
        8 => 'INTEGER',
        10 => 'FLOAT',
        23 => 'BOOLEAN',
        24 => 'DECFLOAT(16)',
        25 => 'DECFLOAT(34)',
        26 => 'INT128',
        27 => 'DOUBLE',
        28 => 'TIME WITH TIME ZONE',
        29 => 'TIMESTAMP WITH TIME ZONE',
        701 => 'DECIMAL',
        702 => 'NUMERIC',
        14 => 'CHARACTER',
        37 => 'VARCHAR',
        12 => 'DATE',
        13 => 'TIME',
        35 => 'TIMESTAMP',
        261 => 'BLOB',
        40 => 'CSTRING',
        16 => 'BIGINT',
    ];

    /** @var array<int, string> */
    public const FK_ACTIONS = [
        0 => 'NO ACTION',
        1 => 'CASCADE',
        2 => 'SET DEFAULT',
        3 => 'SET NULL',
    ];

    /** @var list<int> */
    public const PAGE_SIZES = [4096, 8192, 16384];

    /** @var list<string> */
    public const SERVER_TYPES = [
        'other',
        'FB_2.1',
        'FB_2.5',
        'FB_3.0',
        'FB_3.5',
        'FB_4.0',
        'FB_5.0',
    ];

    /** @var list<string> */
    public const NUMERIC_TYPES = [
        'SMALLINT',
        'INTEGER',
        'BIGINT',
        'FLOAT',
        'DOUBLE',
        'DECIMAL',
        'NUMERIC',
    ];

    /** @var array<string, ?string> */
    private const CHARSET_MAP = [
        'UTF8' => 'UTF-8',
        'UNICODE_FSS' => 'UTF-8',
        'ASCII' => 'ASCII',
        'NONE' => null,
        'OCTETS' => null,
        'ISO8859_1' => 'ISO-8859-1',
        'ISO8859_2' => 'ISO-8859-2',
        'ISO8859_3' => 'ISO-8859-3',
        'ISO8859_4' => 'ISO-8859-4',
        'ISO8859_5' => 'ISO-8859-5',
        'ISO8859_6' => 'ISO-8859-6',
        'ISO8859_7' => 'ISO-8859-7',
        'ISO8859_8' => 'ISO-8859-8',
        'ISO8859_9' => 'ISO-8859-9',
        'ISO8859_13' => 'ISO-8859-13',
        'WIN1250' => 'Windows-1250',
        'WIN1251' => 'Windows-1251',
        'WIN1252' => 'Windows-1252',
        'WIN1253' => 'Windows-1253',
        'WIN1254' => 'Windows-1254',
        'WIN1255' => 'Windows-1255',
        'WIN1256' => 'Windows-1256',
        'WIN1257' => 'Windows-1257',
        'WIN1258' => 'Windows-1258',
        'DOS437' => 'CP437',
        'DOS737' => 'CP737',
        'DOS775' => 'CP775',
        'DOS850' => 'CP850',
        'DOS852' => 'CP852',
        'DOS857' => 'CP857',
        'DOS858' => 'CP858',
        'DOS860' => 'CP860',
        'DOS861' => 'CP861',
        'DOS862' => 'CP862',
        'DOS863' => 'CP863',
        'DOS864' => 'CP864',
        'DOS865' => 'CP865',
        'DOS866' => 'CP866',
        'DOS869' => 'CP869',
        'KOI8R' => 'KOI8-R',
        'KOI8U' => 'KOI8-U',
        'BIG_5' => 'BIG-5',
        'GB_2312' => 'EUC-CN',
        'GBK' => 'GBK',
        'GB18030' => 'GB18030',
        'EUCJ_0208' => 'EUC-JP',
        'SJIS_0208' => 'SJIS',
        'CP943C' => 'CP932',
        'KSC_5601' => 'EUC-KR',
        'TIS620' => 'TIS-620',
        'CYRL' => 'Windows-1251',
    ];

    /** @var list<string> */
    private const SYSTEM_TABLES = [
        'RDB$CHARACTER_SETS',
        'RDB$CHECK_CONSTRAINTS',
        'RDB$COLLATIONS',
        'RDB$DATABASE',
        'RDB$DEPENDENCIES',
        'RDB$EXCEPTIONS',
        'RDB$FIELD_DIMENSIONS',
        'RDB$FIELDS',
        'RDB$FILES',
        'RDB$FILTERS',
        'RDB$FORMATS',
        'RDB$FUNCTION_ARGUMENTS',
        'RDB$FUNCTIONS',
        'RDB$GENERATORS',
        'RDB$INDEX_SEGMENTS',
        'RDB$INDICES',
        'RDB$LOG_FILES',
        'RDB$PAGES',
        'RDB$PROCEDURE_PARAMETERS',
        'RDB$PROCEDURES',
        'RDB$REF_CONSTRAINTS',
        'RDB$RELATION_CONSTRAINTS',
        'RDB$RELATION_FIELDS',
        'RDB$RELATIONS',
        'RDB$ROLES',
        'RDB$SECURITY_CLASSES',
        'RDB$TRANSACTIONS',
        'RDB$TRIGGER_MESSAGES',
        'RDB$TRIGGERS',
        'RDB$TYPES',
        'RDB$USER_PRIVILEGES',
        'RDB$VIEW_RELATIONS',
    ];

    /** @var list<string> */
    private const RESERVED_WORDS = [
        'ACTION', 'ACTIVE', 'ADD', 'ADMIN', 'AFTER', 'ALL', 'ALTER', 'AND', 'ANY',
        'AS', 'ASC', 'ASCENDING', 'AT', 'AUTO', 'AUTODLL', 'AVG', 'BASED', 'BASENAME',
        'BASE_NAME', 'BEFORE', 'BEGIN', 'BETWEEN', 'BLOB', 'BLOBEDIT', 'BUFFER', 'BY',
        'CACHE', 'CASCADE', 'CAST', 'CHAR', 'CHARACTER', 'CHARACTER_LENGTH',
        'CHAR_LENGTH', 'CHECK', 'CHECK_POINT_LEN', 'CHECK_POINT_LENGTH', 'COLLATE',
        'COLUMN', 'COMMIT', 'COMMITTED', 'COMPILETIME', 'COMPUTED', 'CLOSE',
        'CONDITIONAL', 'CONNECT', 'CONSTRAINT', 'CONTAINING', 'CONTINUE', 'COUNT',
        'CREATE', 'CSTRING', 'CURRENT', 'CURRENT_DATE', 'CURRENT_TIME',
        'CURRENT_TIMESTAMP', 'CURSOR', 'DATABASE', 'DATE', 'DAY', 'DB_KEY', 'DEBUG',
        'DEC', 'DECIMAL', 'DECLARE', 'DEFAULT', 'DELETE', 'DESC', 'DESCENDING',
        'DESCRIBE', 'DESCRIPTOR', 'DISCONNECT', 'DISPLAY', 'DISTINCT', 'DO', 'DOMAIN',
        'DOUBLE', 'DROP', 'ECHO', 'EDIT', 'ELSE', 'END', 'ENTRY_POINT', 'ESCAPE',
        'EVENT', 'EXCEPTION', 'EXECUTE', 'EXISTS', 'EXIT', 'EXTERN', 'EXTERNAL',
        'EXTRACT', 'FETCH', 'FILE', 'FILTER', 'FLOAT', 'FOR', 'FOREIGN', 'FOUND',
        'FREE_IT', 'FROM', 'FULL', 'FUNCTION', 'GDSCODE', 'GENERATOR', 'GEN_ID',
        'GLOBAL', 'GOTO', 'GRANT', 'GROUP', 'GROUP_COMMIT_WAIT',
        'GROUP_COMMIT_WAIT_TIME', 'HAVING', 'HELP', 'HOUR', 'IF', 'IMMEDIATE', 'IN',
        'INACTIVE', 'INDEX', 'INDICATOR', 'INIT', 'INNER', 'INPUT', 'INPUT_TYPE',
        'INSERT', 'INT', 'INTEGER', 'INTO', 'IS', 'ISOLATION', 'ISQL', 'JOIN', 'KEY',
        'LC_MESSAGES', 'LC_TYPE', 'LEFT', 'LENGTH', 'LEV', 'LEVEL', 'LIKE', 'LOGFILE',
        'LOG_BUFFER_SIZE', 'LOG_BUF_SIZE', 'LONG', 'MANUAL', 'MAX', 'MAXIMUM',
        'MAXIMUM_SEGMENT', 'MAX_SEGMENT', 'MERGE', 'MESSAGE', 'MIN', 'MINIMUM',
        'MINUTE', 'MODULE_NAME', 'MONTH', 'NAMES', 'NATIONAL', 'NATURAL', 'NCHAR',
        'NO', 'NOAUTO', 'NOT', 'NULL', 'NUMERIC', 'NUM_LOG_BUFS', 'NUM_LOG_BUFFERS',
        'OCTET_LENGTH', 'OF', 'ON', 'ONLY', 'OPEN', 'OPTION', 'OR', 'ORDER', 'OUTER',
        'OUTPUT', 'OUTPUT_TYPE', 'OVERFLOW', 'PAGE', 'PAGELENGTH', 'PAGES',
        'PAGE_SIZE', 'PARAMETER', 'PASSWORD', 'PLAN', 'POSITION', 'POST_EVENT',
        'PRECISION', 'PREPARE', 'PROCEDURE', 'PROTECTED', 'PRIMARY', 'PRIVILEGES',
        'PUBLIC', 'QUIT', 'RAW_PARTITIONS', 'RDB$DB_KEY', 'READ', 'REAL',
        'RECORD-VERSION', 'REFERENCES', 'RELEASE', 'RESERV', 'RESERVING', 'RESTRICT',
        'RETAIN', 'RETURN', 'RETURNING_VALUES', 'RETURNS', 'REVOKE', 'RIGHT', 'ROLE',
        'ROLLBACK', 'RUNTIME', 'SCHEMA', 'SECOND', 'SEGMENT', 'SELECT', 'SET',
        'SHADOW', 'SHARED', 'SHELL', 'SHOW', 'SINGULAR', 'SIZE', 'SMALLINT',
        'SNAPSHOT', 'SOME', 'SORT', 'SQLCODE', 'SQLERROR', 'SQLWARNING', 'STABILITY',
        'STARTING', 'STARTS', 'STATEMENT', 'STATIC', 'STATISTICS', 'SUB_TYPE', 'SUM',
        'SUSPEND', 'TABLE', 'TERMINATOR', 'THEN', 'TIME', 'TIMESTAMP', 'TO',
        'TRANSACTION', 'TRANSLATE', 'TRANSLATION', 'TRIGGER', 'TRIM', 'TYPE',
        'UNCOMMITTED', 'UNION', 'UNIQUE', 'UPDATE', 'UPPER', 'USER', 'USING', 'VALUE',
        'VALUES', 'VARCHAR', 'VARIABLE', 'VARYING', 'VERSION', 'VIEW', 'WAIT',
        'WEEKDAY', 'WHEN', 'WHENEVER', 'WHERE', 'WHILE', 'WITH', 'WORK', 'WRITE',
        'YEAR', 'YEARDAY', 'BIGINT', 'CASE', 'CURRENT_CONNECTION', 'CURRENT_ROLE',
        'CURRENT_USER', 'CURRENT_TRANSACTION', 'RECREATE', 'ROW_COUNT', 'SAVEPOINT',
        'ABS', 'BOOLEAN', 'BOTH', 'FALSE', 'LEADING', 'TRAILING', 'TRUE', 'UNKNOWN',
    ];

    /**
     * @return list<string>
     */
    public static function presetCharsets(): array
    {
        $charsets = array_keys(self::CHARSET_MAP);
        sort($charsets, SORT_STRING);

        return $charsets;
    }

    /**
     * @return array<int, string>
     */
    public static function datatypes(): array
    {
        return self::DATATYPES;
    }

    public static function charsetToPhpEncoding(?string $fbCharset): ?string
    {
        if ($fbCharset === null || trim($fbCharset) === '') {
            return null;
        }

        $key = strtoupper(trim($fbCharset));

        return array_key_exists($key, self::CHARSET_MAP) ? self::CHARSET_MAP[$key] : null;
    }

    /**
     * @return list<string>
     */
    public static function reservedWords(): array
    {
        return self::RESERVED_WORDS;
    }

    /**
     * @return list<string>
     */
    public static function systemTables(): array
    {
        return self::SYSTEM_TABLES;
    }

    /**
     * Parse a configured server identifier such as 'FB_3.0' into [family, version].
     *
     * @return array{0: string, 1: int|string}
     */
    public static function parseServerInfo(string $serverString): array
    {
        if (preg_match('/([A-Z]+)_([0-9]+)\.([0-9]+)/', $serverString, $matches) === 1) {
            return [$matches[1], $matches[2] . $matches[3]];
        }

        return ['', 0];
    }

    /**
     * Resolve Firebird internal RDB$FIELD_TYPE / RDB$FIELD_SUB_TYPE codes to a SQL type name.
     */
    public static function resolveDatatype(int $type, ?int $subtype = null): string
    {
        if ($subtype === null || $subtype === 0 || $type === 261 || $type === 14) {
            return self::DATATYPES[$type] ?? 'unknown';
        }
        if ($subtype === 1) {
            return 'NUMERIC';
        }
        if ($subtype === 2) {
            return 'DECIMAL';
        }

        return 'unknown';
    }

    /**
     * Format a column/domain descriptor array into a display SQL datatype string.
     *
     * @param array<string, mixed> $field
     * @param array<string, array<string, mixed>> $domains
     */
    public static function formatTypeString(array $field, array $domains = []): string
    {
        $type = (string) ($field['type'] ?? '');
        if ($type !== '' && isset($domains[$type])) {
            $field = $domains[$type];
            $type = (string) ($field['type'] ?? '');
        }

        $str = $type;
        switch ($type) {
            case 'CHARACTER':
            case 'VARCHAR':
                $size = (int) ($field['size'] ?? 0);
                if ($size > 0) {
                    $str .= '(' . $size . ')';
                }
                break;

            case 'DECIMAL':
            case 'NUMERIC':
                $prec = (int) ($field['prec'] ?? 0);
                if ($prec > 0) {
                    $str .= '(' . $prec;
                    $scale = (int) ($field['scale'] ?? 0);
                    if ($scale > 0) {
                        $str .= ',' . $scale;
                    }
                    $str .= ')';
                }
                break;
        }

        return $str;
    }

    public static function isNumericType(string $type): bool
    {
        return in_array($type, self::NUMERIC_TYPES, true);
    }
}
