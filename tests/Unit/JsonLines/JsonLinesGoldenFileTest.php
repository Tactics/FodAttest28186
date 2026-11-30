<?php

namespace Tests\Unit\JsonLines;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Child;
use Tactics\FodAttest28186\JsonLines\Contact;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Organisator;
use Tactics\FodAttest28186\JsonLines\Periode;
use Tactics\FodAttest28186\JsonLines\Schuldenaar;

final class JsonLinesGoldenFileTest extends TestCase
{
    public function testAttestWithFivePeriodesProducesTheGoldenFile(): void
    {
        $contact = new Contact('FENIX-C-10003', 'belcotax@example.org', 'nl', 'Sportdienst', 'Belcotax', null, '+3232000000');
        $organisator = Organisator::organisation(
            'FENIX-D-10003',
            '0308.357.159',
            'Stad Voorbeeld - Sportdienst',
            new Address('Grote Markt', '1', null, '2000', 'Antwerpen', 'BE')
        );
        $home = new Address('Voorbeeldstraat', '12', '3', '2000', 'Antwerpen', 'BE');
        $schuldenaar = new Schuldenaar('FENIX-SCH-000123', '99.09.09-999.97', 'Peeters', 'An', $home);
        $child = new Child('FENIX-PERS-4711', '00000000128', 'Peeters', 'Lotte', null, $home);

        $attest = new FiscaalAttest('FENIX-28186-2026-981', $organisator, $schuldenaar, $child, [
            new Periode(new DateTimeImmutable('2026-07-13'), new DateTimeImmutable('2026-07-17'), 5, '12.50', '62.50'),
            new Periode(new DateTimeImmutable('2026-02-16'), new DateTimeImmutable('2026-02-20'), 5, '20.00', '100'),
            new Periode(new DateTimeImmutable('2026-08-17'), new DateTimeImmutable('2026-08-21'), '4.5', null, '60.00'),
            new Periode(new DateTimeImmutable('2026-04-07'), new DateTimeImmutable('2026-04-10'), 4, '15', '60.00'),
            new Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), 5, '12.5', '62.5'),
        ]);

        $export = (new JsonLinesExporter())->export($contact, [$attest]);

        $this->assertStringEqualsFile(__DIR__ . '/../Fixtures/fiche-281-86-2026.jsonl', $export->content());
    }
}
