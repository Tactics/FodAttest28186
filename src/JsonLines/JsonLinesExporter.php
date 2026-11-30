<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * Builds a Belcotax-on-web 2.0 JSON Lines file for fiche 281.86 (income year 2026 and later).
 *
 * Every fiscaal attest is checked against Belcotax's blocking rules first. An invalid attest is left out with all
 * its fiches and reported, so the file is always accepted as a whole. An invalid contact, organisator or certifier
 * makes every attest that uses it invalid. Only resources used by a written fiche are written.
 *
 * Every resource is written once, before the fiches. No header, totals or delete lines are ever written.
 * Keys are unique across the whole file: a resource key may only repeat with identical data.
 */
final class JsonLinesExporter
{
    /**
     * @param FiscaalAttest[] $fiscaalAttests
     *
     * @throws DuplicateKeyException when keys collide, also between attests that are not written
     */
    public function export(Contact $contact, array $fiscaalAttests): JsonLinesExport
    {
        self::lines($contact, $fiscaalAttests);

        $contactReasons = ResourceRules::contact($contact);
        $resourceReasons = [InvalidResource::ORGANISATOR => [], InvalidResource::CERTIFIER => []];
        $skippedPerResource = [InvalidResource::CONTACT => [], InvalidResource::ORGANISATOR => [], InvalidResource::CERTIFIER => []];
        $written = [];
        $skipped = [];
        $warnings = [];

        foreach ($fiscaalAttests as $attest) {
            $keyBase = $attest->keyBase();
            $reasons = [];
            if ($contactReasons !== []) {
                $reasons[] = Reason::of(Reason::CONTACT_INVALID, ['key' => $contact->key()]);
                $skippedPerResource[InvalidResource::CONTACT][$contact->key()][] = $keyBase;
            }
            foreach (self::sharedResourcesOf($attest) as $role => $resource) {
                $key = $resource->key();
                if (!isset($resourceReasons[$role][$key])) {
                    $resourceReasons[$role][$key] = $resource instanceof Organisator
                        ? ResourceRules::organisator($resource)
                        : ResourceRules::certifier($resource);
                }
                if ($resourceReasons[$role][$key] !== []) {
                    $reasons[] = Reason::of(
                        $role === InvalidResource::ORGANISATOR ? Reason::ORGANISATOR_INVALID : Reason::CERTIFIER_INVALID,
                        ['key' => $key]
                    );
                    $skippedPerResource[$role][$key][] = $keyBase;
                }
            }
            $reasons = array_merge($reasons, AttestRules::blocking($attest));
            foreach (AttestRules::warnings($attest) as $warning) {
                $warnings[] = new Warning($keyBase, $warning);
            }

            if ($reasons === []) {
                $written[] = $attest;
            } else {
                $skipped[] = new SkippedAttest($keyBase, $reasons);
            }
        }

        $resourceReasons[InvalidResource::CONTACT] = [$contact->key() => $contactReasons];
        if ($contactReasons !== [] && $skippedPerResource[InvalidResource::CONTACT] === []) {
            $skippedPerResource[InvalidResource::CONTACT][$contact->key()] = [];
        }
        $invalidResources = [];
        foreach ($skippedPerResource as $role => $keyBasesPerKey) {
            foreach ($keyBasesPerKey as $key => $keyBases) {
                $invalidResources[] = new InvalidResource($role, (string) $key, $resourceReasons[$role][$key], $keyBases);
            }
        }

        $lines = $written === [] ? [[], []] : self::lines($contact, $written);

        return new JsonLinesExport(
            array_merge(array_values($lines[0]), array_values($lines[1])),
            array_map('strval', array_keys($lines[1])),
            new ValidationReport($skipped, $invalidResources, $warnings)
        );
    }

    /**
     * @param FiscaalAttest[] $fiscaalAttests
     *
     * @return array{array<string, string>, array<string, string>} resource lines and fiche lines, by key
     */
    private static function lines(Contact $contact, array $fiscaalAttests): array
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

        return [$resourceLines, $ficheLines];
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
     * @return array<string, Organisator|Certifier>
     */
    private static function sharedResourcesOf(FiscaalAttest $attest): array
    {
        $resources = [InvalidResource::ORGANISATOR => $attest->organisator()];
        $certifier = $attest->certifier();
        if ($certifier !== null) {
            $resources[InvalidResource::CERTIFIER] = $certifier;
        }

        return $resources;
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
