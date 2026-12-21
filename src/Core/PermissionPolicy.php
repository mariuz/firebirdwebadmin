<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

/**
 * Evaluates whether the active user is permitted to execute actions belonging
 * to a given panel based on connection state, open panel state, and $HIDE_PANELS.
 */
final class PermissionPolicy
{
    /**
     * @param list<array<int, array<int, string>>> $panelGroups
     * @param list<string> $hidePanels
     */
    public static function canAccessPanel(
        string $user,
        string $panelName,
        bool $requireConnected,
        bool $isConnected,
        array $panelGroups,
        array $hidePanels,
        bool $sysdbaGetAll = false,
    ): bool {
        if ($requireConnected && !$isConnected) {
            return false;
        }

        $isOpen = false;
        foreach ($panelGroups as $group) {
            foreach ($group as $panel) {
                if (($panel[0] ?? '') === $panelName && ($panel[2] ?? '') === 'open') {
                    $isOpen = true;
                    break 2;
                }
            }
        }

        if (!$isOpen) {
            return false;
        }

        if (in_array($panelName, $hidePanels, true) && ($user !== 'SYSDBA' || !$sysdbaGetAll)) {
            return false;
        }

        return true;
    }
}
