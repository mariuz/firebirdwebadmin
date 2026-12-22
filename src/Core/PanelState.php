<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

/**
 * Typed helpers for page panel lists, panel ordering, titles, and password masks.
 */
final class PanelState
{
    /** @var list<string> */
    public const PANEL_ARRAYS = [
        's_database_panels',
        's_tables_panels',
        's_accessories_panels',
        's_sql_panels',
        's_data_panels',
        's_users_panels',
        's_admin_panels',
    ];

    public static function panelArrayForScript(string $script): string
    {
        $base = basename($script);
        if ($base === 'data' || str_starts_with($base, 'data.php')) {
            return 's_data_panels';
        }
        if ($base === 'sql' || str_starts_with($base, 'sql.php')) {
            return 's_sql_panels';
        }

        return 's_sql_panels';
    }

    /**
     * Find the array index of a panel by its identifier name.
     *
     * @param array<int|string, mixed> $panels
     */
    public static function findPanelIndex(array $panels, string $name): int|string|false
    {
        foreach ($panels as $index => $panel) {
            if (is_array($panel) && ($panel[0] ?? '') === $name) {
                return $index;
            }
        }

        return false;
    }

    /**
     * Move the element at $pos to index 0, preserving the order of remaining items.
     *
     * @param array<int, mixed> $items
     * @return list<mixed>
     */
    public static function moveToTop(array $items, int $pos): array
    {
        $reindexed = array_values($items);
        if (!array_key_exists($pos, $reindexed)) {
            return $reindexed;
        }

        $result = [$reindexed[$pos]];
        $count = count($reindexed);
        for ($i = 0; $i < $count; ++$i) {
            if ($i !== $pos) {
                $result[] = $reindexed[$i];
            }
        }

        return $result;
    }

    /**
     * Return the last key of an array (or null if empty).
     *
     * @param array<int|string, mixed> $items
     */
    public static function maxKey(array $items): int|string|null
    {
        if ($items === []) {
            return null;
        }

        return array_key_last($items);
    }

    public static function passwordStars(string $password): string
    {
        $length = strlen($password);

        return $length > 0 ? str_repeat('*', $length) : '';
    }

    public static function buildPageTitle(string $pageLabel, bool $connected, string $database = '', bool $showDb = true): string
    {
        $title = 'Firebird Web Admin / ' . $pageLabel;
        if ($connected && $showDb) {
            $title .= ': ' . $database;
        }

        return $title;
    }
}
