<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\View;

use FirebirdWebAdmin\Database\Charset;
use Twig\Environment;

/**
 * Twig 3 renderer for Enter Data and Edit Data forms (replacing raw HTML
 * string concatenation in inc/DataForm.php).
 */
final class DataFormRenderer
{
    /**
     * Render a row entry or edit form via templates/partials/data_form.html.twig.
     *
     * @param array<string, mixed> $config
     */
    public static function render(array $config, ?Environment $twig = null): string
    {
        $env = $twig ?? TwigFactory::create();
        $table = (string) ($config['table'] ?? '');
        $prefix = (string) ($config['prefix'] ?? 'dt_enter');
        $postfix = (string) ($config['postfix'] ?? '');
        $job = (string) ($config['job'] ?? 'enter');
        $condition = (string) ($config['condition'] ?? '');
        $actionUrl = (string) ($config['action_url'] ?? '/data.php');
        $headline = (string) ($config['headline'] ?? '');
        $maxWidth = (int) ($config['max_width'] ?? 50);
        $fbCharset = isset($config['charset']) && is_string($config['charset']) ? $config['charset'] : null;

        $rawFields = is_array($config['fields'] ?? null) ? $config['fields'] : [];
        $rawValues = is_array($config['values'] ?? null) ? $config['values'] : [];
        $fkData = is_array($config['fk_data'] ?? null) ? $config['fk_data'] : [];
        $blobAs = is_array($config['blob_as'] ?? null) ? $config['blob_as'] : [];
        $dtStrings = is_array($config['dt_strings'] ?? null) ? $config['dt_strings'] : [];
        $sqlStrings = is_array($config['sql_strings'] ?? null) ? $config['sql_strings'] : [];
        $rawButtons = is_array($config['buttons'] ?? null) ? $config['buttons'] : [];
        $rawCheckboxes = is_array($config['checkboxes'] ?? null) ? $config['checkboxes'] : [];

        $nameFor = static fn (string $part): string => $prefix . '_' . $part . ($postfix !== '' ? '_' . $postfix : '');

        $hasBlobs = false;
        $fields = [];
        $idx = 0;
        foreach ($rawFields as $field) {
            if (!is_array($field)) {
                ++$idx;
                continue;
            }
            $fname = (string) ($field['name'] ?? '');
            $ftype = (string) ($field['type'] ?? '');
            $rawVal = $rawValues[$idx] ?? null;
            $valStr = is_string($rawVal)
                ? (string) Charset::toHtml($rawVal, $fbCharset)
                : (is_scalar($rawVal) ? (string) $rawVal : '');

            $elementName = $nameFor('field') . '_' . $idx;

            if ($ftype === 'BLOB') {
                $hasBlobs = true;
                $showBlobLink = ($job === 'edit' && $rawVal !== null);
                $blobUrl = $showBlobLink
                    ? 'showblob.php?where=' . urlencode('WHERE ' . $condition) . '&table=' . urlencode($table) . '&col=' . urlencode($fname)
                    : '';
                $showTextarea = ((int) ($field['stype'] ?? 0) === 1 || ($blobAs[$fname] ?? '') === 'text');

                $fields[] = [
                    'kind' => 'blob',
                    'label' => $fname,
                    'element_name' => $elementName,
                    'file_name' => $nameFor('file') . '_' . $idx,
                    'drop_blob_name' => $nameFor('drop_blob') . '_' . $idx,
                    'show_blob_link' => $showBlobLink,
                    'blob_url' => $blobUrl,
                    'show_textarea' => $showTextarea,
                    'value' => $valStr,
                ];
            } elseif (isset($field['comp'])) {
                $fields[] = [
                    'kind' => 'computed',
                    'label' => $fname,
                    'value' => $valStr,
                ];
            } elseif (isset($fkData[$fname]) && is_array($fkData[$fname])) {
                $fkEntry = $fkData[$fname];
                $fkOptions = is_array($fkEntry['data'] ?? null) ? $fkEntry['data'] : [];
                $fields[] = [
                    'kind' => 'fk',
                    'label' => $fname,
                    'fk_table' => (string) ($fkEntry['table'] ?? ''),
                    'select_html' => HtmlFormBuilder::indexedSelectList($elementName, $fkOptions, $valStr, true),
                ];
            } else {
                if (!isset($field['size'])) {
                    $size = 20;
                    $maxlen = 20;
                } else {
                    $maxlen = (int) $field['size'];
                    $size = ($maxlen + 1 > $maxWidth) ? $maxWidth : ($maxlen + 1);
                }

                $fields[] = [
                    'kind' => 'text',
                    'label' => $fname,
                    'element_name' => $elementName,
                    'size' => $size,
                    'maxlength' => $maxlen,
                    'value' => $valStr,
                ];
            }
            ++$idx;
        }

        $buttons = [];
        foreach ($rawButtons as $btn) {
            if (!is_array($btn)) {
                continue;
            }
            $buttons[] = [
                'type' => (string) ($btn['type'] ?? 'submit'),
                'full_name' => $nameFor((string) ($btn['name'] ?? '')),
                'value' => (string) ($btn['value'] ?? ''),
            ];
        }

        $checkboxes = [];
        foreach ($rawCheckboxes as $cb) {
            if (!is_array($cb)) {
                continue;
            }
            $checkboxes[] = [
                'name' => (string) ($cb['name'] ?? ''),
                'checked' => !empty($cb['checked']),
                'label' => (string) ($cb['label'] ?? ''),
            ];
        }

        return $env->render('partials/data_form.html.twig', [
            'action_url' => $actionUrl,
            'form_name' => $nameFor('form'),
            'config_span_id' => $nameFor('config'),
            'has_blobs' => $hasBlobs,
            'headline' => $headline,
            'table' => $table,
            'fields' => $fields,
            'buttons' => $buttons,
            'checkboxes' => $checkboxes,
            'drop_label' => (string) ($dtStrings['Drop'] ?? 'Drop'),
            'config_label' => (string) ($sqlStrings['Config'] ?? 'Config'),
        ]);
    }
}
