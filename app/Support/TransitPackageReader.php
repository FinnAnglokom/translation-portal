<?php

namespace App\Support;

use ZipArchive;

/**
 * Reads the language pair from a Transit NXT project package (.PPF).
 *
 * A .PPF file is a ZIP archive holding a .PRJ project file in INI format,
 * whose [Languages] section stores Windows language codes (LCIDs).
 */
class TransitPackageReader
{
    /**
     * Common Windows language codes mapped to short language tags.
     *
     * @var array<int, string>
     */
    private const LANGUAGE_CODES = [
        1025 => 'AR', 1026 => 'BG', 1027 => 'CA', 1028 => 'ZH-TW', 1029 => 'CS',
        1030 => 'DA', 1031 => 'DE', 1032 => 'EL', 1033 => 'EN-US', 1035 => 'FI',
        1036 => 'FR', 1037 => 'HE', 1038 => 'HU', 1040 => 'IT', 1041 => 'JA',
        1042 => 'KO', 1043 => 'NL', 1044 => 'NB', 1045 => 'PL', 1046 => 'PT-BR',
        1048 => 'RO', 1049 => 'RU', 1050 => 'HR', 1051 => 'SK', 1053 => 'SV',
        1054 => 'TH', 1055 => 'TR', 1057 => 'ID', 1058 => 'UK', 1060 => 'SL',
        1061 => 'ET', 1062 => 'LV', 1063 => 'LT', 1066 => 'VI', 2052 => 'ZH-CN',
        2055 => 'DE-CH', 2057 => 'EN-GB', 2058 => 'ES-MX', 2060 => 'FR-BE',
        2070 => 'PT', 2074 => 'SR', 3079 => 'DE-AT', 3082 => 'ES', 3084 => 'FR-CA',
        4108 => 'FR-CH', 5129 => 'EN-NZ', 3081 => 'EN-AU', 4105 => 'EN-CA',
        6153 => 'EN-IE', 1052 => 'SQ', 1071 => 'MK', 5146 => 'BS',
    ];

    /**
     * @return array{source: string, target: string}|null
     */
    public static function languagePair(string $path): ?array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return null;
        }

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = (string) $zip->getNameIndex($index);

                if (strcasecmp(pathinfo($name, PATHINFO_EXTENSION), 'prj') !== 0) {
                    continue;
                }

                $contents = $zip->getFromIndex($index, 1024 * 1024);

                return $contents === false ? null : self::parseProjectFile($contents);
            }
        } finally {
            $zip->close();
        }

        return null;
    }

    /**
     * @return array{source: string, target: string}|null
     */
    public static function parseProjectFile(string $contents): ?array
    {
        if (! preg_match('/^\[Languages\](.*?)(^\[|\z)/ms', $contents, $section)) {
            return null;
        }

        preg_match('/^SourceLanguage=(\d+)/m', $section[1], $source);
        preg_match('/^TargetLanguage=(\d+)/m', $section[1], $target);

        if (! isset($source[1], $target[1])) {
            return null;
        }

        return [
            'source' => self::tag((int) $source[1]),
            'target' => self::tag((int) $target[1]),
        ];
    }

    /**
     * Count the files, segments, source words and source characters in a package.
     *
     * The target language folder is named in the project file (for example
     * "Dir=0x0809|.\ENG\"), and the source files are the other language files
     * in the package. Each language file is UTF-16 Transit XML with <Seg> elements.
     *
     * @return array{files: int, segments: int, words: int, characters: int}|null
     */
    public static function statistics(string $path): ?array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return null;
        }

        try {
            $entries = [];
            $targetExtension = null;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = (string) $zip->getNameIndex($index);

                if (str_contains($name, '/') || str_contains($name, '\\') || str_starts_with($name, '$')) {
                    continue;
                }

                $extension = strtoupper(pathinfo($name, PATHINFO_EXTENSION));

                if ($extension === 'PRJ') {
                    $contents = (string) $zip->getFromIndex($index, 1024 * 1024);
                    if (preg_match('/^Dir=[^|]*\|\.?\\\\?([A-Z]{3})/mi', $contents, $match)) {
                        $targetExtension = strtoupper($match[1]);
                    }

                    continue;
                }

                if (in_array($extension, ['FFD', 'COD', ''], true)) {
                    continue;
                }

                $entries[$extension][] = $index;
            }

            unset($entries[$targetExtension]);

            if ($entries === []) {
                return null;
            }

            uasort($entries, fn (array $a, array $b): int => count($b) <=> count($a));
            $sourceFiles = reset($entries);

            $totals = ['files' => 0, 'segments' => 0, 'words' => 0, 'characters' => 0];

            foreach ($sourceFiles as $index) {
                $raw = $zip->getFromIndex($index);

                if ($raw === false) {
                    continue;
                }

                $xml = str_starts_with($raw, "\xFF\xFE") || str_starts_with($raw, "\xFE\xFF")
                    ? mb_convert_encoding($raw, 'UTF-8', 'UTF-16')
                    : $raw;

                if (! str_contains($xml, '<Transit')) {
                    continue;
                }

                $totals['files']++;
                preg_match_all('/<Seg\b[^>]*>(.*?)<\/Seg>/s', $xml, $segments);

                foreach ($segments[1] as $segment) {
                    $text = trim(html_entity_decode(preg_replace('/<[^>]+>/', ' ', $segment), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                    $totals['segments']++;
                    $totals['words'] += preg_match_all("/[\\p{L}\\p{N}][\\p{L}\\p{N}'\\-.\\/]*/u", $text);
                    $totals['characters'] += mb_strlen(preg_replace('/\s+/u', ' ', $text));
                }
            }

            return $totals['files'] > 0 ? $totals : null;
        } finally {
            $zip->close();
        }
    }

    private static function tag(int $code): string
    {
        return self::LANGUAGE_CODES[$code] ?? (string) $code;
    }
}
