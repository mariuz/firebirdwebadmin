<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Core;

final class CustomizationCookie
{
    public const VERSION = 4;
    public const NAME = 'ibwa_customize2';
    public const MAX_BYTES = 32768;

    /**
     * @param array<string, mixed> $customize
     */
    public static function serialize(array $customize, string $defaultLang = 'english'): string|false
    {
        $fkLookups = [];
        if (isset($customize['fk_lookups']) && is_array($customize['fk_lookups'])) {
            foreach ($customize['fk_lookups'] as $tableName => $tableLookups) {
                if (!is_string($tableName) || $tableName === '' || !is_array($tableLookups)) {
                    continue;
                }
                $cleanTable = [];
                foreach ($tableLookups as $fkCol => $lookupCol) {
                    if (!is_string($fkCol) || $fkCol === '' || !is_string($lookupCol) || $lookupCol === '') {
                        continue;
                    }
                    $cleanTable[$fkCol] = $lookupCol;
                }
                if ($cleanTable !== []) {
                    $fkLookups[$tableName] = $cleanTable;
                }
            }
        }

        $wts = [];
        if (isset($customize['wt']) && is_array($customize['wt'])) {
            foreach ($customize['wt'] as $database => $wt) {
                if (!is_string($database) || $database === '' || !is_array($wt)) {
                    continue;
                }
                $wts[$database] = [
                    'table' => isset($wt['table']) ? (string) $wt['table'] : '',
                    'start' => max(1, (int) ($wt['start'] ?? 1)),
                    'order' => isset($wt['order']) ? (string) $wt['order'] : '',
                    'dir' => (strtoupper((string) ($wt['dir'] ?? 'ASC')) === 'DESC') ? 'DESC' : 'ASC',
                ];
            }
        }

        $enter = isset($customize['enter']) && is_array($customize['enter']) ? $customize['enter'] : [];
        $payload = [
            'version' => self::VERSION,
            'language' => LanguageRegistry::sanitize($customize['language'] ?? $defaultLang, $defaultLang),
            'askdel' => (int) ((bool) ($customize['askdel'] ?? 1)),
            'enter' => [
                'another_row' => !empty($enter['another_row']),
                'fk_lookup' => !empty($enter['fk_lookup']),
                'as_new' => !empty($enter['as_new']),
            ],
            'fk_lookups' => $fkLookups,
            'wt' => $wts,
        ];

        return json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public static function parse(mixed $cookieString, array $defaults, string $defaultLang = 'english'): array
    {
        if (!is_string($cookieString) || $cookieString === '' || strlen($cookieString) > self::MAX_BYTES) {
            return $defaults;
        }

        $data = json_decode($cookieString, true);
        if (!is_array($data) || !isset($data['version']) || (int) $data['version'] !== self::VERSION) {
            return $defaults;
        }

        $customize = $defaults;

        if (isset($data['language']) && is_string($data['language'])) {
            $customize['language'] = LanguageRegistry::sanitize($data['language'], $defaultLang);
        }

        if (array_key_exists('askdel', $data)) {
            $customize['askdel'] = (int) ((bool) $data['askdel']);
        }

        if (isset($data['enter']) && is_array($data['enter'])) {
            $customize['enter']['another_row'] = !empty($data['enter']['another_row']);
            $customize['enter']['fk_lookup'] = !empty($data['enter']['fk_lookup']);
            $customize['enter']['as_new'] = !empty($data['enter']['as_new']);
        }

        $customize['fk_lookups'] = [];
        if (isset($data['fk_lookups']) && is_array($data['fk_lookups'])) {
            foreach ($data['fk_lookups'] as $tindex => $lookups) {
                if (!is_string($tindex) || $tindex === '' || preg_match('/[\x00-\x1F\x7F]/', $tindex) === 1 || !is_array($lookups)) {
                    continue;
                }
                foreach ($lookups as $fkCol => $lookupCol) {
                    if (!is_string($fkCol) || $fkCol === '' || !is_string($lookupCol) || $lookupCol === '') {
                        continue;
                    }
                    if (preg_match('/[\x00-\x1F\x7F]/', $fkCol) === 1 || preg_match('/[\x00-\x1F\x7F]/', $lookupCol) === 1) {
                        continue;
                    }
                    $customize['fk_lookups'][$tindex][$fkCol] = $lookupCol;
                }
            }
        }

        $customize['wt'] = [];
        if (isset($data['wt']) && is_array($data['wt'])) {
            foreach ($data['wt'] as $database => $wt) {
                if (!is_string($database) || $database === '' || preg_match('/[\x00-\x1F\x7F]/', $database) === 1 || !is_array($wt)) {
                    continue;
                }
                $table = (isset($wt['table']) && is_string($wt['table']) && preg_match('/[\x00-\x1F\x7F]/', $wt['table']) !== 1) ? $wt['table'] : '';
                $order = (isset($wt['order']) && is_string($wt['order']) && preg_match('/[\x00-\x1F\x7F]/', $wt['order']) !== 1) ? $wt['order'] : '';
                $dir = (isset($wt['dir']) && is_string($wt['dir']) && strtoupper($wt['dir']) === 'DESC') ? 'DESC' : 'ASC';
                $start = isset($wt['start']) ? max(1, (int) $wt['start']) : 1;

                $customize['wt'][$database] = [
                    'table' => $table,
                    'start' => $start,
                    'order' => $order,
                    'dir' => $dir,
                ];
            }
        }

        return $customize;
    }
}
