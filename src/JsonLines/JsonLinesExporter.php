<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * Builds a Belcotax-on-web 2.0 JSON Lines file for fiche 281.86 (income year 2026 and later).
 *
 * Every resource is written once, before the fiches. No header, totals or delete lines are ever written.
 * Keys are unique across the whole file: a resource key may only repeat with identical data.
 */
final class JsonLinesExporter
{
    /**
     * @param FiscaalAttest[] $fiscaalAttests
     *
     * @throws DuplicateKeyException
     */
    public function export(Contact $contact, array $fiscaalAttests): JsonLinesExport
    {
        $resourceLines = [];
        $ficheLines = [];
        self::addResource($resourceLines, $ficheLines, $contact->key(), RecordMapper::contact($contact));

        foreach ($fiscaalAttests as $attest) {
            foreach (self::resourcesOf($attest) as $resource) {
                self::addResource($resourceLines, $ficheLines, $resource[0], $resource[1]);
            }
            foreach ($attest->fiches() as $fiche) {
                $key = $fiche->key();
                if (isset($resourceLines[$key]) || isset($ficheLines[$key])) {
                    throw DuplicateKeyException::fiche($key);
                }
                $ficheLines[$key] = JsonLineEncoder::encode(RecordMapper::fiche($fiche, $contact));
            }
        }

        $ficheKeys = array_map('strval', array_keys($ficheLines));

        return new JsonLinesExport(array_merge(array_values($resourceLines), array_values($ficheLines)), $ficheKeys);
    }

    /**
     * @param array<string, string> $resourceLines
     * @param array<string, string> $ficheLines
     * @param array<string, mixed> $record
     */
    private static function addResource(array &$resourceLines, array $ficheLines, string $key, array $record): void
    {
        if (isset($ficheLines[$key])) {
            throw DuplicateKeyException::resourceUsedByFiche($key);
        }
        $line = JsonLineEncoder::encode($record);
        if (!isset($resourceLines[$key])) {
            $resourceLines[$key] = $line;

            return;
        }
        if ($resourceLines[$key] !== $line) {
            throw DuplicateKeyException::differentResource($key);
        }
    }

    /**
     * @return array<int, array{string, array<string, mixed>}>
     */
    private static function resourcesOf(FiscaalAttest $attest): array
    {
        $resources = [[$attest->organisator()->key(), RecordMapper::organisator($attest->organisator())]];
        $certifier = $attest->certifier();
        if ($certifier !== null) {
            $resources[] = [$certifier->key(), RecordMapper::certifier($certifier)];
        }
        $resources[] = [$attest->schuldenaar()->key(), RecordMapper::schuldenaar($attest->schuldenaar())];
        $resources[] = [$attest->child()->key(), RecordMapper::child($attest->child())];

        return $resources;
    }
}
