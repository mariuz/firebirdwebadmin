<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

final class SqlSplitter
{
    /**
     * Split a Firebird SQL script into individual executable statements,
     * respecting SET TERM directives, quoted strings/identifiers, and SQL comments.
     *
     * @return list<string>
     */
    public static function split(string $sqlScript): array
    {
        $statements = [];
        $term = ';';
        $buffer = '';
        $len = strlen($sqlScript);
        $i = 0;

        while ($i < $len) {
            if ($buffer === '' || self::isCommentsOnly($buffer)) {
                while ($i < $len && ctype_space($sqlScript[$i])) {
                    ++$i;
                }
                if ($i >= $len) {
                    break;
                }

                $remaining = substr($sqlScript, $i);
                $termQuoted = preg_quote($term, '/');
                if (
                    preg_match('/^SET\s+TERM\s+(\S+)\s+' . $termQuoted . '/i', $remaining, $matches)
                    || preg_match('/^SET\s+TERM\s+(\S+?)' . $termQuoted . '/i', $remaining, $matches)
                ) {
                    $term = $matches[1];
                    $buffer = '';
                    $i += strlen($matches[0]);
                    continue;
                }
            }

            $ch = $sqlScript[$i];
            $next = ($i + 1 < $len) ? $sqlScript[$i + 1] : '';

            if ($ch === '-' && $next === '-') {
                $newline = strpos($sqlScript, "\n", $i);
                if ($newline === false) {
                    $buffer .= substr($sqlScript, $i);
                    $i = $len;
                } else {
                    $buffer .= substr($sqlScript, $i, $newline - $i + 1);
                    $i = $newline + 1;
                }
                continue;
            }

            if ($ch === '/' && $next === '*') {
                $endComment = strpos($sqlScript, '*/', $i + 2);
                if ($endComment === false) {
                    $buffer .= substr($sqlScript, $i);
                    $i = $len;
                } else {
                    $buffer .= substr($sqlScript, $i, $endComment - $i + 2);
                    $i = $endComment + 2;
                }
                continue;
            }

            if ($ch === "'") {
                $buffer .= $ch;
                ++$i;
                while ($i < $len) {
                    $c = $sqlScript[$i];
                    $buffer .= $c;
                    ++$i;
                    if ($c === "'") {
                        if ($i < $len && $sqlScript[$i] === "'") {
                            $buffer .= "'";
                            ++$i;
                        } else {
                            break;
                        }
                    }
                }
                continue;
            }

            if ($ch === '"') {
                $buffer .= $ch;
                ++$i;
                while ($i < $len) {
                    $c = $sqlScript[$i];
                    $buffer .= $c;
                    ++$i;
                    if ($c === '"') {
                        if ($i < $len && $sqlScript[$i] === '"') {
                            $buffer .= '"';
                            ++$i;
                        } else {
                            break;
                        }
                    }
                }
                continue;
            }

            $termLen = strlen($term);
            if ($termLen > 0 && substr($sqlScript, $i, $termLen) === $term) {
                $stmt = trim($buffer);
                if ($stmt !== '' && !self::isCommentsOnly($stmt)) {
                    $statements[] = $stmt;
                }
                $buffer = '';
                $i += $termLen;
                continue;
            }

            $buffer .= $ch;
            ++$i;
        }

        $stmt = trim($buffer);
        if ($stmt !== '' && !self::isCommentsOnly($stmt)) {
            $statements[] = $stmt;
        }

        return $statements;
    }

    public static function isCommentsOnly(string $sql): bool
    {
        $stripped = (string) preg_replace('/\/\*.*?\*\//s', '', $sql);
        $stripped = (string) preg_replace('/--[^\r\n]*/', '', $stripped);

        return trim($stripped) === '';
    }
}
