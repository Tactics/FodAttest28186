<?php

namespace Tests\Unit\JsonLines;

use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Contact;
use Tactics\FodAttest28186\JsonLines\DuplicateKeyException;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Schuldenaar;

final class KeyUniquenessTest extends TestCase
{
    public function testAResourceReusedWithIdenticalDataIsWrittenOnce(): void
    {
        $attests = [
            new FiscaalAttest('F86-2026-1', ModelFixtures::organisator('ORG-12'), ModelFixtures::schuldenaar('P-1'), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-2', ModelFixtures::organisator('ORG-12'), ModelFixtures::schuldenaar('P-1'), ModelFixtures::child('C-2'), [ModelFixtures::oneWeek()]),
        ];

        $records = ExportedLines::all((new JsonLinesExporter())->export(ModelFixtures::contact(), $attests));

        $this->assertSame(
            ['C-SPORT', 'ORG-12', 'P-1', 'C-1', 'C-2', 'F86-2026-1-1', 'F86-2026-2-1'],
            array_column($records, 'k')
        );
    }

    public function testAResourceKeyWithDifferentDataIsRefusedWithoutPersonalDataInTheMessage(): void
    {
        $other = new Schuldenaar('P-1', '85073003328', 'Janssens', 'Jan', new Address('Kerkstraat', '3', null, '9000', 'Gent', 'BE'));
        $attests = [
            new FiscaalAttest('F86-2026-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1'), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-2', ModelFixtures::organisator(), $other, ModelFixtures::child('C-2'), [ModelFixtures::oneWeek()]),
        ];

        $message = $this->exportFailure(ModelFixtures::contact(), $attests);

        $this->assertStringContainsString('"P-1"', $message);
        foreach (['99090999997', '85073003328', 'Peeters', 'Janssens', 'Kerkstraat', 'Voorbeeldstraat'] as $personalData) {
            $this->assertStringNotContainsString($personalData, $message);
        }
    }

    public function testTwoFichesWithTheSameKeyAreRefused(): void
    {
        $attests = [
            new FiscaalAttest('F86-2026-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), ModelFixtures::child('C-2'), [ModelFixtures::oneWeek()]),
        ];

        $this->assertStringContainsString('"F86-2026-1-1"', $this->exportFailure(ModelFixtures::contact(), $attests));
    }

    public function testAFicheKeyThatEqualsAnEarlierResourceKeyIsRefused(): void
    {
        $attest = new FiscaalAttest('X', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), ModelFixtures::child('X-1'), [ModelFixtures::oneWeek()]);

        $this->assertStringContainsString('"X-1"', $this->exportFailure(ModelFixtures::contact(), [$attest]));
    }

    public function testAResourceKeyThatEqualsAnEarlierFicheKeyIsRefused(): void
    {
        $attests = [
            new FiscaalAttest('X', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-2', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), ModelFixtures::child('X-1'), [ModelFixtures::oneWeek()]),
        ];

        $this->assertStringContainsString('"X-1"', $this->exportFailure(ModelFixtures::contact(), $attests));
    }

    public function testAResourceKeyThatEqualsTheContactKeyIsRefused(): void
    {
        $attest = new FiscaalAttest('F86-2026-1', ModelFixtures::organisator('C-SPORT'), ModelFixtures::schuldenaar(), ModelFixtures::child(), [ModelFixtures::oneWeek()]);

        $this->assertStringContainsString('"C-SPORT"', $this->exportFailure(ModelFixtures::contact(), [$attest]));
    }

    public function testAFicheKeyThatEqualsTheContactKeyIsRefused(): void
    {
        $contact = new Contact('F86-2026-1-1', 'belcotax@example.org', 'nl', 'Sportdienst');

        $this->assertStringContainsString(
            '"F86-2026-1-1"',
            $this->exportFailure($contact, [ModelFixtures::attest('F86-2026-1', [ModelFixtures::oneWeek()])])
        );
    }

    /**
     * @param FiscaalAttest[] $attests
     */
    private function exportFailure(Contact $contact, array $attests): string
    {
        try {
            (new JsonLinesExporter())->export($contact, $attests);
        } catch (DuplicateKeyException $exception) {
            return $exception->getMessage();
        }
        $this->fail('Expected a DuplicateKeyException');
    }
}
