<?php

namespace Tests\Unit\JsonLines;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Certifier;
use Tactics\FodAttest28186\JsonLines\Child;
use Tactics\FodAttest28186\JsonLines\Contact;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Organisator;
use Tactics\FodAttest28186\JsonLines\Periode;
use Tactics\FodAttest28186\JsonLines\Schuldenaar;

/**
 * Rebuilds the 281.86 fiches of FOD's exampleBelcotax2026.jsonl (27.10.2026) through the model.
 *
 * Fiche keys and field 2010 are derived by the package, so they are left out of the comparison;
 * periodes are compared in start-date order and "$s" without its optional language suffix.
 */
final class FodExampleTest extends TestCase
{
    public function testFodExampleFichesRebuiltThroughTheModelHaveTheSameContent(): void
    {
        $fod = array_map(static function (string $line): array {
            return json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        }, file(__DIR__ . '/../Fixtures/fod-example-281-86-2026.jsonl', FILE_IGNORE_NEW_LINES));

        $export = (new JsonLinesExporter())->export($this->contact(), $this->attests());

        $this->assertEquals(
            self::byKey(array_filter($fod, [self::class, 'isResource'])),
            self::byKey(ExportedLines::resources($export))
        );
        $this->assertEquals(
            array_map([self::class, 'normalisedFiche'], array_values(array_filter($fod, [self::class, 'isFiche']))),
            array_map([self::class, 'normalisedFiche'], ExportedLines::fiches($export))
        );
    }

    private function contact(): Contact
    {
        return new Contact('testContactData', 'test@test.be', 'nl', ['FirstName1', 'FirstName2'], ['LastName1', 'LastName2']);
    }

    /**
     * @return FiscaalAttest[]
     */
    private function attests(): array
    {
        $finances = new Address('Boulevard du Roi AlbertII', "33 \u{a0}", '1', '1030', 'Schaerbeek', 'BE');
        $organisation = Organisator::organisation(
            'testOrganisation',
            '0308357159',
            ['fr' => 'Finances', 'nl' => 'Financiën', 'de' => 'Finanzen'],
            $finances
        )->withLegalForm('FPS');
        $childCarePerson = Organisator::person('testChildCarePerson', '99090999801', 'LastName', 'FirstName', $finances);
        $certifier = new Certifier(
            'testCertifier',
            '0886886638',
            ['fr' => 'Kind en Gezin', 'nl' => 'Kind en Gezin', 'de' => 'Kind en Gezin'],
            new Address('Hallepoortlaan', '27', null, '1060', 'Sint-Gillis', 'BE')
        );
        $parent = new Schuldenaar('testPersonWithNn', '99090999997', 'LastName', 'FirstName', $finances);
        $child = new Child('testChild', '00000000128', 'LastName', 'FirstName', null, $finances);
        $childWithoutNationalNumber = new Child(
            'childWithFirstNameAndBirthdate',
            null,
            'LastName',
            'FirstName',
            new DateTimeImmutable('2020-01-01'),
            $finances
        );
        $childWithOnlyNationalNumber = new Child('childWithNN', '00000000128', null, null, null, null);

        $twoPeriodes = [self::periode('2025-01-01', '2025-10-01', 10, '20', '200'), self::periode('2025-02-01', '2025-03-01', 10, null, '100')];
        $twoPeriodesIntoNextYear = [self::periode('2025-01-01', '2026-04-01', 10, '20', '200'), self::periode('2025-02-01', '2025-03-01', 10, null, '100')];
        $certified = static function (FiscaalAttest $attest) use ($certifier): FiscaalAttest {
            return $attest->withCertification('1', $certifier, new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2025-12-31'));
        };

        return [
            $certified(new FiscaalAttest('F86-L1', $organisation, $parent, $child, [self::periode('2025-01-01', '2025-10-01', 10, '10', '100')])),
            new FiscaalAttest('F86-L2', $organisation, $parent, $child, $twoPeriodes),
            new FiscaalAttest('F86-L3', $organisation, $parent, $child, [self::periode('2025-10-01', '2025-10-01', 1, '20', '20'), self::periode('2025-02-01', '2025-03-01', 10, null, '100')]),
            new FiscaalAttest('F86-L4', $organisation, $parent, $child, [self::periode('2025-01-01', '2025-10-01', 7, '22.85', '160'), self::periode('2025-02-01', '2025-12-01', 100, '11.1', '1111')]),
            new FiscaalAttest('F86-L5', $organisation, $parent, $child, [self::periode('2025-01-01', '2025-10-01', 10, null, '169'), self::periode('2025-02-01', '2025-03-01', 5, null, '84.5')]),
            $certified(new FiscaalAttest('F86-L6', $organisation, $parent, $child, [self::periode('2025-01-01', '2025-01-01', 1, '10', '10')])),
            new FiscaalAttest('F86-L7', $organisation, $parent, $child, $twoPeriodes),
            new FiscaalAttest('F86-L8', $childCarePerson, $parent, $child, $twoPeriodes),
            new FiscaalAttest('F86-L9', $organisation, $parent, $child, $twoPeriodes),
            new FiscaalAttest('F86-L10', $organisation, $parent, $child, $twoPeriodes),
            new FiscaalAttest('F86-L11', $organisation, $parent, $child, $twoPeriodesIntoNextYear),
            new FiscaalAttest('F86-L12', $organisation, $parent, $childWithoutNationalNumber, $twoPeriodesIntoNextYear),
            new FiscaalAttest('F86-L13', $organisation, $parent, $childWithOnlyNationalNumber, $twoPeriodesIntoNextYear),
        ];
    }

    /**
     * @param string|int|null $dayRate
     */
    private static function periode(string $from, string $to, int $days, $dayRate, string $amount): Periode
    {
        return new Periode(new DateTimeImmutable($from), new DateTimeImmutable($to), $days, $dayRate, $amount);
    }

    /**
     * @param array<string, mixed> $record
     */
    private static function isResource(array $record): bool
    {
        return strpos($record['$s'], 'urn:r:d:') === 0;
    }

    /**
     * @param array<string, mixed> $record
     */
    private static function isFiche(array $record): bool
    {
        return strpos($record['$s'], 'urn:f:d:2026:86:') === 0;
    }

    /**
     * @param array<int, array<string, mixed>> $records
     *
     * @return array<string, mixed>
     */
    private static function byKey(array $records): array
    {
        $byKey = [];
        foreach ($records as $record) {
            $byKey[$record['k']] = self::normalised($record);
        }
        ksort($byKey);

        return $byKey;
    }

    /**
     * @param array<string|int, mixed> $fiche
     *
     * @return array<string|int, mixed>
     */
    private static function normalisedFiche(array $fiche): array
    {
        unset($fiche['k'], $fiche['2010']);
        usort($fiche['4101'], static function (array $a, array $b): int {
            return [$a['2055'], $a['2056']] <=> [$b['2055'], $b['2056']];
        });

        return self::normalised($fiche);
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private static function normalised($value)
    {
        if (is_array($value)) {
            $value = array_map([self::class, 'normalised'], $value);
            if (isset($value['$s'])) {
                $value['$s'] = preg_replace('/:(nl|fr|de)$/', '', $value['$s']);
            }
            ksort($value);

            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return number_format($value, 2, '.', '');
        }

        return $value;
    }
}
