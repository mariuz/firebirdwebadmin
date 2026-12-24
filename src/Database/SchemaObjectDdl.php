<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

use FirebirdWebAdmin\Security\Identifiers;

/**
 * Pure Firebird DDL builders for schema accessory objects
 * (domains, indices, exceptions, and generators).
 */
final class SchemaObjectDdl
{
    /**
     * Build a CREATE DOMAIN statement from domain definition fields.
     *
     * @param array<string, mixed> $domdefs
     */
    public static function createDomain(array $domdefs, int $dialect = 3): ?string
    {
        $quotedName = Identifiers::quote($domdefs['name'] ?? '', $dialect);
        $dtype = DdlBuilder::buildDatatype($domdefs);
        if ($quotedName === false || $dtype === '') {
            return null;
        }

        $checkStr = '';
        $rawCheck = is_string($domdefs['check'] ?? null) ? trim($domdefs['check']) : '';
        if ($rawCheck !== '') {
            $hasValueOrNot = stripos($rawCheck, 'VALUE') !== false || stripos($rawCheck, 'NOT') !== false;
            $checkStr = $hasValueOrNot
                ? ' CHECK (' . $rawCheck . ')'
                : ' CHECK (VALUE ' . $rawCheck . ')';
        }

        $collateStr = '';
        $rawCollate = is_string($domdefs['collate'] ?? null) ? trim($domdefs['collate']) : '';
        if ($rawCollate !== '' && Identifiers::isValid($rawCollate)) {
            $collateStr = ' COLLATE ' . $rawCollate;
        }

        $defaultVal = is_string($domdefs['default'] ?? null) ? $domdefs['default'] : '';
        $rawNotNull = $domdefs['notnull'] ?? false;
        $notNull = ($rawNotNull === true || $rawNotNull === 'yes' || $rawNotNull === 1 || $rawNotNull === '1')
            ? ' NOT NULL'
            : '';

        return 'CREATE DOMAIN ' . $quotedName . ' AS ' . $dtype
            . ($defaultVal !== '' ? ' DEFAULT ' . $defaultVal : '')
            . $notNull
            . $checkStr
            . $collateStr;
    }

    /**
     * Build the ordered list of ALTER DOMAIN statements transitioning $olddef to $domdef.
     * Returns null when names or modified datatype are invalid.
     *
     * @param array<string, mixed> $olddef
     * @param array<string, mixed> $domdef
     * @return list<string>|null
     */
    public static function alterDomainStatements(array $olddef, array $domdef, int $dialect = 3): ?array
    {
        $oldName = is_string($olddef['name'] ?? null) ? $olddef['name'] : '';
        $newName = is_string($domdef['name'] ?? null) ? $domdef['name'] : '';
        $qOld = Identifiers::quote($oldName, $dialect);
        $qNew = Identifiers::quote($newName, $dialect);
        if ($qOld === false || $qNew === false) {
            return null;
        }

        $statements = [];

        if ($newName !== $oldName) {
            $statements[] = 'ALTER DOMAIN ' . $qOld . ' TO ' . $qNew;
        }

        if (ColumnDiff::isDatatypeModified($olddef, $domdef)) {
            $dtype = DdlBuilder::buildDatatype($domdef);
            if ($dtype === '') {
                return null;
            }
            $statements[] = 'ALTER DOMAIN ' . $qNew . ' TYPE ' . $dtype;
        }

        $oldDefault = is_string($olddef['default'] ?? null) ? $olddef['default'] : '';
        $newDefault = is_string($domdef['default'] ?? null) ? $domdef['default'] : '';
        if ($oldDefault !== '' && $newDefault === '') {
            $statements[] = 'ALTER DOMAIN ' . $qNew . ' DROP DEFAULT';
        } elseif ($newDefault !== '' && $oldDefault !== $newDefault) {
            $statements[] = 'ALTER DOMAIN ' . $qNew . ' SET DEFAULT ' . $newDefault;
        }

        $oldCheck = is_string($olddef['check'] ?? null) ? trim($olddef['check']) : '';
        $newCheck = is_string($domdef['check'] ?? null) ? trim($domdef['check']) : '';
        if ($oldCheck !== '' && ($newCheck === '' || $oldCheck !== $newCheck)) {
            $statements[] = 'ALTER DOMAIN ' . $qNew . ' DROP CONSTRAINT';
        }
        if ($newCheck !== '' && $oldCheck !== $newCheck) {
            $statements[] = 'ALTER DOMAIN ' . $qNew . ' ADD CHECK ' . $newCheck;
        }

        return $statements;
    }

    public static function dropDomain(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP DOMAIN ' . $quoted;
    }

    /**
     * Build a CREATE [UNIQUE] ASC|DESC INDEX statement with validated column segments.
     *
     * @param list<string> $segments
     * @param list<string> $validCols
     * @return array{sql: ?string, error: ?string}
     */
    public static function createIndex(
        string $name,
        string $table,
        array $segments,
        array $validCols,
        string $direction = 'ASC',
        bool $unique = false,
        int $dialect = 3
    ): array {
        $quotedName = Identifiers::quote(trim($name), $dialect);
        $quotedTable = Identifiers::quote(trim($table), $dialect);
        if ($quotedName === false || $quotedTable === false) {
            return ['sql' => null, 'error' => 'Invalid index or table name'];
        }

        $quotedSegs = [];
        foreach ($segments as $rawSeg) {
            $seg = trim($rawSeg);
            if ($seg === '') {
                return ['sql' => null, 'error' => 'Invalid index column'];
            }
            $matched = $seg;
            if ($validCols !== []) {
                if (in_array($seg, $validCols, true)) {
                    $matched = $seg;
                } elseif (in_array(strtoupper($seg), $validCols, true)) {
                    $matched = strtoupper($seg);
                } else {
                    return ['sql' => null, 'error' => 'Invalid index column'];
                }
            }
            $qSeg = Identifiers::quote($matched, $dialect);
            if ($qSeg === false) {
                return ['sql' => null, 'error' => 'Invalid index column'];
            }
            $quotedSegs[] = $qSeg;
        }

        if ($quotedSegs === []) {
            return ['sql' => null, 'error' => 'No index columns specified'];
        }

        $dir = Identifiers::sanitizeOrderDir($direction);
        $sql = 'CREATE '
            . ($unique ? 'UNIQUE ' : '')
            . $dir . ' INDEX ' . $quotedName
            . ' ON ' . $quotedTable
            . ' (' . implode(', ', $quotedSegs) . ')';

        return ['sql' => $sql, 'error' => null];
    }

    public static function alterIndexState(string $name, string $state, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);
        if ($quoted === false) {
            return null;
        }

        $safeState = strtoupper(trim($state)) === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE';

        return 'ALTER INDEX ' . $quoted . ' ' . $safeState;
    }

    public static function dropIndex(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP INDEX ' . $quoted;
    }

    public static function createException(string $name, string $message, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false
            ? null
            : 'CREATE EXCEPTION ' . $quoted . " '" . Identifiers::escapeString($message) . "'";
    }

    public static function alterException(string $name, string $message, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false
            ? null
            : 'ALTER EXCEPTION ' . $quoted . " '" . Identifiers::escapeString($message) . "'";
    }

    public static function dropException(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP EXCEPTION ' . $quoted;
    }

    /**
     * Build CREATE GENERATOR (and optional SET GENERATOR) statements.
     *
     * @return list<string>|null
     */
    public static function createGenerator(string $name, ?int $startValue = null, int $dialect = 3): ?array
    {
        $quoted = Identifiers::quote($name, $dialect);
        if ($quoted === false) {
            return null;
        }

        $stmts = ['CREATE GENERATOR ' . $quoted];
        if ($startValue !== null) {
            $stmts[] = 'SET GENERATOR ' . $quoted . ' TO ' . $startValue;
        }

        return $stmts;
    }

    public static function dropGenerator(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP GENERATOR ' . $quoted;
    }

    public static function createRole(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote(strtoupper(trim($name)), $dialect);

        return $quoted === false ? null : 'CREATE ROLE ' . $quoted;
    }

    public static function dropRole(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote(trim($name), $dialect);

        return $quoted === false ? null : 'DROP ROLE ' . $quoted;
    }

    public static function grantRole(string $role, string $user, int $dialect = 3): ?string
    {
        $quotedRole = Identifiers::quote(trim($role), $dialect);
        $upperUser = strtoupper(trim($user));
        $quotedUser = $upperUser === 'PUBLIC' ? 'PUBLIC' : Identifiers::quote($upperUser, $dialect);
        if ($quotedRole === false || $quotedUser === false) {
            return null;
        }

        return 'GRANT ' . $quotedRole . ' TO ' . $quotedUser;
    }

    public static function revokeRole(string $role, string $user, int $dialect = 3): ?string
    {
        $quotedRole = Identifiers::quote(trim($role), $dialect);
        $upperUser = strtoupper(trim($user));
        $quotedUser = $upperUser === 'PUBLIC' ? 'PUBLIC' : Identifiers::quote($upperUser, $dialect);
        if ($quotedRole === false || $quotedUser === false) {
            return null;
        }

        return 'REVOKE ' . $quotedRole . ' FROM ' . $quotedUser;
    }

    /**
     * Extract the view identifier from a CREATE [OR ALTER] / RECREATE VIEW statement.
     */
    public static function extractViewName(string $source): string
    {
        if (preg_match('/\b(?:CREATE(?:\s+OR\s+ALTER)?|RECREATE)\s+VIEW\s+(?:"((?:""|[^"])+)"|([A-Za-z_][A-Za-z0-9_$]*))/i', $source, $m) === 1) {
            if ($m[1] !== '') {
                return str_replace('""', '"', $m[1]);
            }

            return $m[2];
        }

        $chunks = preg_split('/\s+/', trim($source), 4);

        return is_array($chunks) && isset($chunks[2]) ? $chunks[2] : '';
    }

    public static function buildCreateView(string $source, bool $withCheckOption = false): string
    {
        return $withCheckOption ? $source . "\nWITH CHECK OPTION" : $source;
    }

    public static function dropView(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP VIEW ' . $quoted;
    }

    /**
     * Build an isql script to create a trigger from trigger definition fields.
     *
     * @param array<string, mixed> $triggerDefs
     */
    public static function buildCreateTriggerScript(array $triggerDefs, int $dialect = 3): string
    {
        $qName = Identifiers::quote($triggerDefs['name'] ?? '', $dialect);
        $qTable = Identifiers::quote($triggerDefs['table'] ?? '', $dialect);
        if ($qName === false || $qTable === false) {
            return '';
        }

        $statusRaw = is_string($triggerDefs['status'] ?? null) ? $triggerDefs['status'] : '';
        $status = strcasecmp($statusRaw, 'Inactive') === 0 ? 'Inactive' : 'Active';

        $phaseRaw = is_string($triggerDefs['phase'] ?? null) ? $triggerDefs['phase'] : '';
        $phase = strcasecmp($phaseRaw, 'after') === 0 ? 'after' : 'before';

        $allowedTypes = ['insert', 'update', 'delete'];
        $types = [];
        if (isset($triggerDefs['type']) && is_array($triggerDefs['type'])) {
            foreach ($triggerDefs['type'] as $t) {
                $lt = strtolower(trim(is_scalar($t) ? (string) $t : ''));
                if (in_array($lt, $allowedTypes, true) && !in_array($lt, $types, true)) {
                    $types[] = $lt;
                }
            }
        }
        if ($types === []) {
            return '';
        }

        $isql = "SET TERM !! ;\n"
            . 'CREATE TRIGGER ' . $qName . ' FOR ' . $qTable
            . ' ' . $status . ' ' . $phase . ' ' . implode(' OR ', $types);

        $pos = isset($triggerDefs['pos']) && is_numeric($triggerDefs['pos']) ? (int) $triggerDefs['pos'] : 0;
        if ($pos !== 0) {
            $isql .= ' POSITION ' . $pos;
        }

        $source = is_string($triggerDefs['source'] ?? null) ? $triggerDefs['source'] : '';

        return $isql . " AS\n" . $source . "\nSET TERM ; !!\n";
    }

    /**
     * Build an isql script to drop and recreate an existing trigger.
     *
     * @param array<string, mixed> $triggerDefs
     */
    public static function buildModifyTriggerScript(string $name, array $triggerDefs, int $dialect = 3): string
    {
        $qName = Identifiers::quote($name, $dialect);
        $createSql = self::buildCreateTriggerScript($triggerDefs, $dialect);
        if ($qName === false || $createSql === '') {
            return '';
        }

        return 'DROP TRIGGER ' . $qName . ";\n" . $createSql;
    }

    public static function dropTrigger(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP TRIGGER ' . $quoted;
    }

    public static function decodeTriggerStatus(int $inactiveFlag): string
    {
        return $inactiveFlag === 1 ? 'Inactive' : 'Active';
    }

    public static function decodeTriggerPhase(int $triggerType): string
    {
        return ($triggerType & 0x01) !== 0 ? 'before' : 'after';
    }

    /**
     * Decode Firebird's RDB$TRIGGER_TYPE bitmask into ordered event names.
     *
     * @return list<string>
     */
    public static function decodeTriggerEvents(int $triggerType): array
    {
        $val = ($triggerType + 1) >> 1;
        $types = [];
        while ($val > 0) {
            $slot = $val & 0x03;
            if ($slot === 1) {
                $types[] = 'insert';
            } elseif ($slot === 2) {
                $types[] = 'update';
            } elseif ($slot === 3) {
                $types[] = 'delete';
            }
            $val >>= 2;
        }

        return $types;
    }

    /**
     * Extract the procedure identifier from a CREATE [OR ALTER] / RECREATE / ALTER PROCEDURE statement.
     */
    public static function extractProcedureName(string $source): string
    {
        if (preg_match('/\b(?:CREATE(?:\s+OR\s+ALTER)?|RECREATE|ALTER)\s+PROCEDURE\s+(?:"((?:""|[^"])+)"|([A-Za-z_][A-Za-z0-9_$]*))/i', $source, $m) === 1) {
            if ($m[1] !== '') {
                return str_replace('""', '"', $m[1]);
            }

            return $m[2];
        }

        $chunks = preg_split('/\s+/', trim($source), 4);

        return is_array($chunks) && isset($chunks[2]) ? $chunks[2] : '';
    }

    public static function buildProcedureScript(string $source): string
    {
        if (trim($source) === '') {
            return '';
        }

        return "SET TERM !! ;\n" . $source . "\nSET TERM ; !!\n";
    }

    public static function dropProcedure(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP PROCEDURE ' . $quoted;
    }

    /**
     * Format stored-procedure input parameter list: " (P1 INTEGER, P2 VARCHAR (20))".
     *
     * @param list<array<string, mixed>> $params
     */
    public static function formatProcedureInputParams(array $params): string
    {
        if ($params === []) {
            return '';
        }

        $parts = [];
        foreach ($params as $param) {
            $name = is_string($param['name'] ?? null) ? $param['name'] : '';
            if ($name === '') {
                continue;
            }
            $parts[] = $name . ' ' . DdlBuilder::buildDatatype($param);
        }

        return $parts === [] ? '' : ' (' . implode(', ', $parts) . ')';
    }

    /**
     * Format stored-procedure RETURNS clause: "RETURNS (R1 INTEGER)\n".
     *
     * @param list<array<string, mixed>> $params
     */
    public static function formatProcedureReturnParams(array $params): string
    {
        if ($params === []) {
            return '';
        }

        $parts = [];
        foreach ($params as $param) {
            $name = is_string($param['name'] ?? null) ? $param['name'] : '';
            if ($name === '') {
                continue;
            }
            $parts[] = $name . ' ' . DdlBuilder::buildDatatype($param);
        }

        return $parts === [] ? '' : 'RETURNS (' . implode(', ', $parts) . ")\n";
    }

    /**
     * Build the ALTER PROCEDURE editable source template from procedure metadata.
     *
     * @param array<string, mixed> $procedure
     */
    public static function buildModifyProcedureSource(array $procedure): string
    {
        $name = is_string($procedure['name'] ?? null) ? $procedure['name'] : '';
        $rawIn = self::normalizeParamList($procedure['in'] ?? null);
        $rawOut = self::normalizeParamList($procedure['out'] ?? null);
        $body = is_string($procedure['source'] ?? null) ? $procedure['source'] : '';

        return 'ALTER PROCEDURE ' . $name
            . self::formatProcedureInputParams($rawIn) . "\n"
            . self::formatProcedureReturnParams($rawOut)
            . "AS\n"
            . $body . ' !!';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function normalizeParamList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $entry = [];
            foreach ($item as $k => $v) {
                if (is_string($k)) {
                    $entry[$k] = $v;
                }
            }
            $result[] = $entry;
        }

        return $result;
    }

    public static function dropUdf(string $name, int $dialect = 3): ?string
    {
        $quoted = Identifiers::quote($name, $dialect);

        return $quoted === false ? null : 'DROP EXTERNAL FUNCTION ' . $quoted;
    }

    public static function formatUdfTypeSize(int $typeCode, ?int $length, ?int $precision, ?int $scale): string
    {
        return match ($typeCode) {
            16 => '(' . (int) $precision . ',' . abs((int) $scale) . ')',
            14, 37 => '(' . (int) $length . ')',
            default => '',
        };
    }
}
