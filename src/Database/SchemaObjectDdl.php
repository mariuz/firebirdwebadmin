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
        $dtype = DdlBuilder::buildDatatype($domdefs, 'domain', 'create');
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
        $notNull = ($domdefs['notnull'] ?? '') === 'yes' ? ' NOT NULL' : '';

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
            $dtype = DdlBuilder::buildDatatype($domdef, 'column', 'create');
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
}
