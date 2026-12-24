<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Pure helpers for Firebird index metadata normalization, sorting, diffing,
 * and escaped HTML table rendering.
 */
final class IndexHelper
{
    /**
     * Allowlist index table sort columns.
     */
    public static function sanitizeSortOrder(string $order): string
    {
        return $order === 'table' ? 'table' : 'name';
    }

    /**
     * Compute the next sort column and direction when clicking an index header.
     *
     * @return array{order: string, dir: string}
     */
    public static function toggleSortOrder(string $currentOrder, string $currentDir, string $requestedOrder): array
    {
        $nextOrder = self::sanitizeSortOrder($requestedOrder);
        $curOrder = self::sanitizeSortOrder($currentOrder);
        $curDir = strtoupper($currentDir) === 'DESC' ? 'DESC' : 'ASC';

        if ($curOrder === $nextOrder) {
            return [
                'order' => $nextOrder,
                'dir' => $curDir === 'ASC' ? 'DESC' : 'ASC',
            ];
        }

        return [
            'order' => $nextOrder,
            'dir' => 'ASC',
        ];
    }

    /**
     * Split, trim, filter, and uppercase a comma-separated index segment list.
     *
     * @return list<string>
     */
    public static function normalizeSegments(string $rawSegments): array
    {
        $segments = [];
        foreach (explode(',', $rawSegments) as $part) {
            $trimmed = strtoupper(trim($part));
            if ($trimmed !== '') {
                $segments[] = $trimmed;
            }
        }

        return $segments;
    }

    /**
     * Normalize raw RDB$INDICES / RDB$INDEX_SEGMENTS rows into the application's
     * index map, fixing untrimmed Firebird CHAR index names and RDB$UNIQUE_FLAG = 0.
     *
     * @param list<array<string, mixed>> $rows
     * @return array<string, array{table: string, dir: string, uniq: bool, active: bool, pos: int, seg: array<int, string>}>
     */
    public static function parseIndexRows(array $rows): array
    {
        $indices = [];

        foreach ($rows as $row) {
            $iname = trim((string) ($row['INAME'] ?? ''));
            if ($iname === '') {
                continue;
            }

            $pos = isset($row['POS']) ? (int) $row['POS'] : 0;
            if (!isset($indices[$iname])) {
                $indices[$iname] = [
                    'table' => trim((string) ($row['RNAME'] ?? '')),
                    'dir' => (isset($row['ITYPE']) && (int) $row['ITYPE'] === 1) ? 'DESC' : 'ASC',
                    'uniq' => isset($row['UFLAG']) && (int) $row['UFLAG'] === 1,
                    'active' => !(isset($row['IFLAG']) && (int) $row['IFLAG'] === 1),
                    'pos' => $pos,
                    'seg' => [],
                ];
            }

            $indices[$iname]['seg'][$pos] = trim((string) ($row['FNAME'] ?? ''));
        }

        return $indices;
    }

    /**
     * Determine whether an index must be dropped and recreated based on form input.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $submitted
     */
    public static function isModified(string $currentName, array $existing, array $submitted): bool
    {
        $existingSegs = [];
        if (isset($existing['seg']) && is_array($existing['seg'])) {
            foreach ($existing['seg'] as $seg) {
                $trimmed = strtoupper(trim((string) $seg));
                if ($trimmed !== '') {
                    $existingSegs[] = $trimmed;
                }
            }
        }

        $submittedName = strtoupper(trim((string) ($submitted['name'] ?? '')));
        $submittedTable = trim((string) ($submitted['table'] ?? ''));
        $submittedDir = strtoupper(trim((string) ($submitted['dir'] ?? 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';
        $submittedUniq = !empty($submitted['uniq']);
        $submittedActive = !empty($submitted['active']);
        $submittedSegs = self::normalizeSegments((string) ($submitted['segs'] ?? ''));

        $existingDir = strtoupper(trim((string) ($existing['dir'] ?? 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';

        return (string) ($existing['table'] ?? '') !== $submittedTable
            || strtoupper(trim($currentName)) !== $submittedName
            || $existingDir !== $submittedDir
            || !empty($existing['uniq']) !== $submittedUniq
            || !empty($existing['active']) !== $submittedActive
            || $existingSegs !== $submittedSegs;
    }

    /**
     * Render the Bootstrap 5 index details table with escaped content.
     *
     * @param array<string, array<string, mixed>> $indices
     * @param array<string, string> $labels
     */
    public static function renderIndexTable(
        array $indices,
        string $order,
        string $dir,
        string $nameUrl,
        string $tableUrl,
        array $labels
    ): string {
        $sortOrder = self::sanitizeSortOrder($order);
        $sortDir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $lblName = self::esc($labels['Name'] ?? 'Name');
        $lblTable = self::esc($labels['Table'] ?? 'Table');
        $lblActive = self::esc($labels['Active'] ?? 'Active');
        $lblUnique = self::esc($labels['Unique'] ?? 'Unique');
        $lblSort = self::esc($labels['Sort'] ?? 'Sort');
        $lblColumns = self::esc($labels['Columns'] ?? 'Columns');
        $lblYes = self::esc($labels['Yes'] ?? 'Yes');
        $lblNo = self::esc($labels['No'] ?? 'No');

        if ($sortOrder === 'name') {
            $nameTitle = ($sortDir === 'ASC') ? '*&nbsp;' . $lblName : $lblName . '&nbsp;*';
            $tableTitle = $lblTable;
        } else {
            $nameTitle = $lblName;
            $tableTitle = ($sortDir === 'ASC') ? '*&nbsp;' . $lblTable : $lblTable . '&nbsp;*';
        }

        $safeNameUrl = self::esc($nameUrl);
        $safeTableUrl = self::esc($tableUrl);

        $html = "<table class=\"table table-bordered table-hover\">\n"
            . "  <tr align=\"left\">\n"
            . '    <th class="detail"><a href="' . $safeNameUrl . '">' . $nameTitle . "</a></th>\n"
            . '    <th class="detail">' . $lblActive . "</th>\n"
            . '    <th class="detail">' . $lblUnique . "</th>\n"
            . '    <th class="detail">' . $lblSort . "</th>\n"
            . '    <th class="detail"><a href="' . $safeTableUrl . '">' . $tableTitle . "</a></th>\n"
            . '    <th class="detail">' . $lblColumns . "</th>\n"
            . "  </tr>\n";

        foreach ($indices as $iname => $index) {
            $uniqFlag = !empty($index['uniq']) ? $lblYes : $lblNo;
            $activeFlag = !empty($index['active']) ? $lblYes : $lblNo;

            $segItems = [];
            if (isset($index['seg']) && is_array($index['seg'])) {
                foreach ($index['seg'] as $seg) {
                    $segItems[] = self::esc((string) $seg);
                }
            }
            $segs = implode(',&nbsp;', $segItems);

            $html .= "  <tr>\n"
                . '    <td class="detail">' . self::esc((string) $iname) . "</td>\n"
                . '    <td align="center" class="detail">' . $activeFlag . "</td>\n"
                . '    <td align="center" class="detail">' . $uniqFlag . "</td>\n"
                . '    <td class="detail">' . self::esc((string) ($index['dir'] ?? 'ASC')) . "</td>\n"
                . '    <td class="detail">' . self::esc((string) ($index['table'] ?? '')) . "</td>\n"
                . '    <td class="detail">' . $segs . "</td>\n"
                . "  </tr>\n";
        }

        $html .= "</table>\n";

        return $html;
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
