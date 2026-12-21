<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Security;

final class WhereParser
{
    /**
     * Strictly parse a primary-key equality WHERE clause:
     *   [WHERE] <col> = <literal> [AND <col> = <literal> ...]
     *
     * @param list<string> $allowedColumns
     * @return array{sql: string, params: list<string>}|false
     */
    public static function parse(mixed $where, array $allowedColumns = [], int $dialect = 3): array|false
    {
        if (!is_string($where)) {
            return false;
        }

        $expr = trim($where);
        if ($expr === '') {
            return false;
        }

        if (preg_match('/^WHERE\s+/i', $expr, $m)) {
            $expr = substr($expr, strlen($m[0]));
        }

        $len = strlen($expr);
        $pos = 0;
        $clauses = [];
        $params = [];

        while ($pos < $len) {
            while ($pos < $len && ctype_space($expr[$pos])) {
                ++$pos;
            }
            if ($pos >= $len) {
                return false;
            }

            $col = '';
            if ($expr[$pos] === '"') {
                ++$pos;
                $closed = false;
                while ($pos < $len) {
                    $ch = $expr[$pos];
                    ++$pos;
                    if ($ch === '"') {
                        if ($pos < $len && $expr[$pos] === '"') {
                            $col .= '"';
                            ++$pos;
                        } else {
                            $closed = true;
                            break;
                        }
                    } else {
                        $col .= $ch;
                    }
                }
                if (!$closed || $col === '') {
                    return false;
                }
            } elseif (preg_match('/\G([A-Za-z_][A-Za-z0-9_$]*)/A', $expr, $m, 0, $pos)) {
                $col = $m[1];
                $pos += strlen($col);
            } else {
                return false;
            }

            if ($allowedColumns !== []) {
                if (!in_array($col, $allowedColumns, true)) {
                    return false;
                }
            } elseif (!Identifiers::isValid($col)) {
                return false;
            }

            $quotedCol = Identifiers::quote($col, $dialect);
            if ($quotedCol === false) {
                return false;
            }

            while ($pos < $len && ctype_space($expr[$pos])) {
                ++$pos;
            }
            if ($pos >= $len || $expr[$pos] !== '=') {
                return false;
            }
            ++$pos;
            while ($pos < $len && ctype_space($expr[$pos])) {
                ++$pos;
            }
            if ($pos >= $len) {
                return false;
            }

            if ($expr[$pos] === "'") {
                ++$pos;
                $val = '';
                $closed = false;
                while ($pos < $len) {
                    $ch = $expr[$pos];
                    ++$pos;
                    if ($ch === "'") {
                        if ($pos < $len && $expr[$pos] === "'") {
                            $val .= "'";
                            ++$pos;
                        } else {
                            $closed = true;
                            break;
                        }
                    } else {
                        $val .= $ch;
                    }
                }
                if (!$closed) {
                    return false;
                }
            } elseif (preg_match('/\G(-?\d+(?:\.\d+)?)/A', $expr, $m, 0, $pos)) {
                $val = $m[1];
                $pos += strlen($val);
            } else {
                return false;
            }

            $clauses[] = $quotedCol . ' = ?';
            $params[] = $val;

            while ($pos < $len && ctype_space($expr[$pos])) {
                ++$pos;
            }
            if ($pos >= $len) {
                break;
            }

            if (preg_match('/\GAND\s+/Ai', $expr, $m, 0, $pos)) {
                $pos += strlen($m[0]);
            } else {
                return false;
            }
        }

        if ($clauses === []) {
            return false;
        }

        return ['sql' => implode(' AND ', $clauses), 'params' => $params];
    }
}
