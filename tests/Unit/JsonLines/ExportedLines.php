<?php

namespace Tests\Unit\JsonLines;

use Tactics\FodAttest28186\JsonLines\JsonLinesExport;

final class ExportedLines
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(JsonLinesExport $export): array
    {
        $lines = explode("\n", rtrim($export->content(), "\n"));

        return array_map(static function (string $line): array {
            return json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        }, $lines);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fiches(JsonLinesExport $export): array
    {
        return array_values(array_filter(self::all($export), static function (array $record): bool {
            return strpos($record['$s'], 'urn:f:d:') === 0;
        }));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function resources(JsonLinesExport $export): array
    {
        return array_values(array_filter(self::all($export), static function (array $record): bool {
            return strpos($record['$s'], 'urn:r:d:') === 0;
        }));
    }
}
