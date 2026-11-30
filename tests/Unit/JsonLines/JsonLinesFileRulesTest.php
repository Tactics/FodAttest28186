<?php

namespace Tests\Unit\JsonLines;

use DateTime;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Days;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Periode;

final class JsonLinesFileRulesTest extends TestCase
{
    public function testEachResourceIsWrittenOnceBeforeTheFichesThatUseIt(): void
    {
        $sharedSchuldenaar = ModelFixtures::schuldenaar('P-1');
        $attests = [
            new FiscaalAttest('F86-2026-1', ModelFixtures::organisator('ORG-12'), $sharedSchuldenaar, ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-2', ModelFixtures::organisator('ORG-12'), $sharedSchuldenaar, ModelFixtures::child('C-2'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-3', ModelFixtures::organisator('ORG-13'), $sharedSchuldenaar, ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
        ];

        $records = ExportedLines::all((new JsonLinesExporter())->export(ModelFixtures::contact(), $attests));

        $this->assertSame(
            ['C-SPORT', 'ORG-12', 'P-1', 'C-1', 'C-2', 'ORG-13', 'F86-2026-1-1', 'F86-2026-2-1', 'F86-2026-3-1'],
            array_column($records, 'k')
        );
        foreach ($records as $record) {
            $this->assertArrayHasKey('$s', $record);
            $this->assertArrayHasKey('k', $record);
        }
    }

    public function testNoHeaderTotalsOrDeleteRecordsAreWritten(): void
    {
        $attest = ModelFixtures::attest('F86-2026-1', [ModelFixtures::oneWeek(), ModelFixtures::oneWeek()]);

        $records = ExportedLines::all((new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]));

        $this->assertSame(
            ['urn:r:d:c:1', 'urn:r:d:o:1', 'urn:r:d:p:1', 'urn:r:d:p:1', 'urn:f:d:2026:86:2'],
            array_column($records, '$s')
        );
        foreach (['2064', '5100', '5200', '5300'] as $totalsField) {
            $this->assertArrayNotHasKey($totalsField, $records[4]);
        }
    }

    public function testHalfDaysAreRoundedUpAndTheAmountIsKept(): void
    {
        $attest = ModelFixtures::attest('F86-2026-1', [
            new Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), '4.5', '17.30', '77.85'),
            new Periode(new DateTimeImmutable('2026-07-13'), new DateTimeImmutable('2026-07-13'), '0.5', null, '8.65'),
        ]);

        $export = (new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]);

        $this->assertStringContainsString(
            '"4101":[{"2055":"2026-07-06","2056":"2026-07-10","2110":5,"2111":17.30,"2060":77.85},'
            . '{"2055":"2026-07-13","2056":"2026-07-13","2110":1,"2060":8.65}]',
            $export->content()
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    public function dayCounts(): array
    {
        return [
            'zero fraction' => ['4.0', 4],
            'smallest fraction' => ['4.01', 5],
            'half day' => ['4.5', 5],
            'whole' => ['4', 4],
        ];
    }

    /**
     * @dataProvider dayCounts
     */
    public function testAnyFractionOfADayIsRoundedUp(string $days, int $expected): void
    {
        $this->assertSame($expected, Days::fromInput($days)->roundedUp());
    }

    public function testAnAttestWithoutPeriodesIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ModelFixtures::attest('F86-2026-1', []);
    }

    public function testAmountsAreWrittenAsExactDecimalEuros(): void
    {
        $attest = ModelFixtures::attest('F86-2026-1', [
            new Periode(new DateTime('2026-01-05 13:45:00'), new DateTime('2026-01-05 18:00:00'), 1, '10.2', '10.20'),
            new Periode(new DateTimeImmutable('2026-01-12'), new DateTimeImmutable('2026-01-16'), 5, null, '0.30'),
            new Periode(new DateTimeImmutable('2026-01-19'), new DateTimeImmutable('2026-01-23'), 5, 17, '1234567.890'),
        ]);

        $export = (new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]);

        $this->assertStringContainsString(
            '"4101":[{"2055":"2026-01-05","2056":"2026-01-05","2110":1,"2111":10.20,"2060":10.20},'
            . '{"2055":"2026-01-12","2056":"2026-01-16","2110":5,"2060":0.30},'
            . '{"2055":"2026-01-19","2056":"2026-01-23","2110":5,"2111":17.00,"2060":1234567.89}]',
            $export->content()
        );
    }

    public function testFloatAmountsAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Periode(new DateTimeImmutable('2026-01-05'), new DateTimeImmutable('2026-01-05'), 1, null, 10.2);
    }

    public function testAmountsWithMoreThanTwoDecimalsAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Periode(new DateTimeImmutable('2026-01-05'), new DateTimeImmutable('2026-01-05'), 1, null, '10.205');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function countries(): array
    {
        return [
            'Belgium' => ['BE', '150'],
            'Germany (schema example)' => ['DE', '103'],
            'Netherlands' => ['NL', '129'],
            'France' => ['FR', '111'],
            'Luxembourg' => ['LU', '113'],
            'United Kingdom' => ['GB', '112'],
            'United States' => ['US', '402'],
            'Morocco' => ['MA', '354'],
            'Turkey' => ['TR', '262'],
            'Japan' => ['JP', '209'],
            'Kosovo' => ['XK', '153'],
            'lower case' => ['be', '150'],
        ];
    }

    /**
     * @dataProvider countries
     */
    public function testIsoCountriesAreWrittenAsNisCodes(string $iso2, string $nis): void
    {
        $abroad = new Address('Hauptstraße', '12a', null, '10115', 'Somewhere', $iso2);
        $attest = new FiscaalAttest('F86-2026-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1', $abroad), ModelFixtures::child(), [ModelFixtures::oneWeek()]);

        $export = (new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]);

        $this->assertStringContainsString(
            '{"$s":"urn:r:d:p:1","k":"P-1","i":{"ssin":"99090999997"},"fn":["An"],"ln":["Peeters"],'
            . '"a":{"s":"Hauptstraße","n":"12a","p":"10115","c":"Somewhere","l":"' . $nis . '"}}',
            $export->content()
        );
    }

    public function testAnUnknownCountryIsRefused(): void
    {
        $nowhere = new Address('Street', '1', null, '1000', 'City', 'ZZ');
        $attest = new FiscaalAttest('F86-2026-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1', $nowhere), ModelFixtures::child(), [ModelFixtures::oneWeek()]);

        $this->expectException(InvalidArgumentException::class);

        (new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]);
    }
}
