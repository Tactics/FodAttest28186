<?php

namespace Tests\Unit\JsonLines;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Periode;

final class FicheSplittingTest extends TestCase
{
    /**
     * @return array<string, array{int, int[]}>
     */
    public function periodeCounts(): array
    {
        return [
            '1 periode' => [1, [1]],
            '4 periodes' => [4, [4]],
            '5 periodes' => [5, [4, 1]],
            '9 periodes' => [9, [4, 4, 1]],
            '39 periodes' => [39, [4, 4, 4, 4, 4, 4, 4, 4, 4, 3]],
        ];
    }

    /**
     * @dataProvider periodeCounts
     *
     * @param int[] $expectedPeriodesPerFiche
     */
    public function testPeriodesAreSplitIntoFichesOfAtMostFour(int $periodeCount, array $expectedPeriodesPerFiche): void
    {
        $attest = ModelFixtures::attest('F86-2026-981', array_reverse(self::weeklyPeriodes($periodeCount)));

        $fiches = ExportedLines::fiches((new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]));

        $this->assertSame($expectedPeriodesPerFiche, array_map(static function (array $fiche): int {
            return count($fiche['4101']);
        }, $fiches));
        foreach ($fiches as $index => $fiche) {
            $expectedKey = 'F86-2026-981-' . ($index + 1);
            $this->assertSame($expectedKey, $fiche['k']);
            $this->assertSame($expectedKey, $fiche['2010']);
        }
    }

    public function testPeriodesAreDistributedInStartDateOrder(): void
    {
        $attest = ModelFixtures::attest('F86-2026-981', [
            self::periode('2026-08-03'),
            self::periode('2026-02-02'),
            self::periode('2026-07-06'),
            self::periode('2026-04-06'),
            self::periode('2026-07-13'),
        ]);

        $fiches = ExportedLines::fiches((new JsonLinesExporter())->export(ModelFixtures::contact(), [$attest]));

        $this->assertSame(['2026-02-02', '2026-04-06', '2026-07-06', '2026-07-13'], array_column($fiches[0]['4101'], '2055'));
        $this->assertSame(['2026-08-03'], array_column($fiches[1]['4101'], '2055'));
    }

    public function testTheSameInputAlwaysGetsTheSameFicheKeysAndContent(): void
    {
        $periodes = self::weeklyPeriodes(9);
        $shuffled = [$periodes[4], $periodes[8], $periodes[0], $periodes[6], $periodes[2], $periodes[7], $periodes[1], $periodes[5], $periodes[3]];
        $exporter = new JsonLinesExporter();

        $first = $exporter->export(ModelFixtures::contact(), [ModelFixtures::attest('F86-2026-981', $periodes)]);
        $second = $exporter->export(ModelFixtures::contact(), [ModelFixtures::attest('F86-2026-981', $shuffled)]);

        $this->assertSame(['F86-2026-981-1', 'F86-2026-981-2', 'F86-2026-981-3'], $first->ficheKeys());
        $this->assertSame($first->ficheKeys(), $second->ficheKeys());
        $this->assertSame($first->content(), $second->content());
    }

    public function testPeriodesWithTheSameStartDateAreOrderedIndependentlyOfInputOrder(): void
    {
        $from = new DateTimeImmutable('2026-07-06');
        $periodes = [
            new Periode($from, $from->modify('+2 days'), 3, '15.00', '45.00'),
            new Periode($from, $from->modify('+4 days'), 4, '15.00', '60.00'),
            new Periode($from, $from->modify('+4 days'), 5, '12.00', '60.00'),
            new Periode($from, $from->modify('+4 days'), 5, '15.00', '70.00'),
            new Periode($from, $from->modify('+4 days'), 5, '15.00', '75.00'),
            new Periode($from, $from->modify('+4 days'), 5, null, '75.00'),
            new Periode($from, $from->modify('+4 days'), '4.5', '15.00', '75.00'),
        ];
        $shuffled = [$periodes[4], $periodes[6], $periodes[1], $periodes[5], $periodes[0], $periodes[3], $periodes[2]];
        $reversed = array_reverse($periodes);
        $exporter = new JsonLinesExporter();

        $expected = $exporter->export(ModelFixtures::contact(), [ModelFixtures::attest('F86-2026-981', $periodes)])->content();

        $this->assertSame($expected, $exporter->export(ModelFixtures::contact(), [ModelFixtures::attest('F86-2026-981', $shuffled)])->content());
        $this->assertSame($expected, $exporter->export(ModelFixtures::contact(), [ModelFixtures::attest('F86-2026-981', $reversed)])->content());
    }

    /**
     * @return Periode[]
     */
    private static function weeklyPeriodes(int $count): array
    {
        $periodes = [];
        $monday = new DateTimeImmutable('2026-01-05');
        for ($week = 0; $week < $count; $week++) {
            $periodes[] = self::periode($monday->modify(sprintf('+%d weeks', $week))->format('Y-m-d'));
        }

        return $periodes;
    }

    private static function periode(string $monday): Periode
    {
        $from = new DateTimeImmutable($monday);

        return new Periode($from, $from->modify('+4 days'), 5, '15.00', '75.00');
    }
}
