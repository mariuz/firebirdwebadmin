<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

/**
 * Null-safe, strictly HTML-escaped Bootstrap 5 form widget builder.
 */
final class HtmlFormBuilder
{
    private static function esc(mixed $value): string
    {
        return htmlspecialchars((string) (is_scalar($value) ? $value : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Render HTML attribute pairs from an associative array.
     *
     * @param array<string, mixed> $tags
     */
    public static function tagsString(array $tags): string
    {
        $out = '';
        foreach ($tags as $tag => $val) {
            if (preg_match('/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/', $tag) !== 1) {
                continue;
            }
            $out .= sprintf(' %s="%s"', $tag, self::esc($val));
        }

        return $out;
    }

    /**
     * @param list<mixed> $options
     * @param array<string, mixed> $tags
     */
    public static function selectList(
        string $name,
        array $options,
        mixed $selected = null,
        bool $empty = false,
        array $tags = [],
        int $size = 1,
    ): string {
        $indexed = [];
        foreach ($options as $opt) {
            $key = is_scalar($opt) ? (string) $opt : '';
            $indexed[$key] = $key;
        }

        return self::indexedSelectList($name, $indexed, $selected, $empty, $tags, $size);
    }

    /**
     * @param array<int|string, mixed> $options
     * @param array<string, mixed> $tags
     */
    public static function indexedSelectList(
        string $name,
        array $options,
        mixed $selected = null,
        bool $empty = false,
        array $tags = [],
        int $size = 1,
    ): string {
        $isMulti = is_array($selected);
        $selectedList = $isMulti
            ? array_map(static fn (mixed $v): string => self::esc($v), $selected)
            : null;
        $selectedScalar = (!$isMulti && $selected !== null) ? self::esc($selected) : null;

        $safeName = self::esc($name);
        $html = '<select class="form-control" id="' . $safeName . '" name="' . $safeName . '" size="' . $size . '"' . self::tagsString($tags) . ">\n";
        if ($empty) {
            $html .= "<option />\n";
        }

        foreach ($options as $idx => $opt) {
            $safeOpt = self::esc($opt);
            $safeIdx = self::esc($idx);
            $html .= '<option value="' . $safeIdx . '"';
            if (
                ($selectedList !== null && in_array($safeIdx, $selectedList, true))
                || ($selectedScalar !== null && $safeIdx === $selectedScalar)
            ) {
                $html .= ' selected';
            }
            $html .= '>' . $safeOpt . "</option>\n";
        }
        $html .= "</select>\n";

        return $html;
    }

    /**
     * @param array<string, mixed> $tags
     */
    public static function textField(
        string $name,
        int|string $size,
        int|string|null $maxlength = null,
        mixed $value = null,
        string $type = 'text',
        array $tags = [],
    ): string {
        $safeName = self::esc($name);
        $html = '<input class="form-control" type="' . self::esc($type) . '" id="' . $safeName . '" name="' . $safeName . '" size="' . self::esc($size) . '"';
        if ($maxlength !== null) {
            $html .= ' maxlength="' . self::esc($maxlength) . '"';
        }
        if ($value !== null) {
            $html .= ' value="' . self::esc($value) . '"';
        }
        $html .= self::tagsString($tags) . ">\n";

        return $html;
    }

    public static function hiddenField(string $name, mixed $value): string
    {
        return '<input type="hidden" name="' . self::esc($name) . '" value="' . self::esc($value) . "\">\n";
    }

    /**
     * @param array<string, mixed> $tags
     */
    public static function checkbox(string $name, mixed $value, bool $checked, array $tags = []): string
    {
        $safeName = self::esc($name);
        $checkedStr = $checked ? ' checked' : '';

        return '<input type="checkbox" name="' . $safeName . '" id="' . $safeName . '" value="' . self::esc($value) . '"' . $checkedStr . self::tagsString($tags) . '>';
    }

    public static function renderLinkAttrs(string $urlOrAttrs): string
    {
        $str = trim($urlOrAttrs);
        if (str_starts_with($str, 'data-')) {
            return 'href="#" ' . $str;
        }

        return 'href="' . self::esc($str) . '"';
    }

    public static function commentLinkAttrs(string $type, string $name): string
    {
        return 'data-action="comment-area"'
            . ' data-type="' . self::esc($type) . '"'
            . ' data-name="' . self::esc($name) . '"';
    }
}
