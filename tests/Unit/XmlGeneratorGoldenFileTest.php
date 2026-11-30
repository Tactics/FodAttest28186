<?php

namespace Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\Enum\FodCountryCode;
use Tactics\FodAttest28186\Enum\FodFileType;
use Tactics\FodAttest28186\Enum\FodLanguageCode;
use Tactics\FodAttest28186\Enum\FodSendCode;
use Tactics\FodAttest28186\Enum\FodSheetType;
use Tactics\FodAttest28186\Model\Certifier\Certifier;
use Tactics\FodAttest28186\Model\Child\Child;
use Tactics\FodAttest28186\Model\Child\ChildWithNationalRegistry;
use Tactics\FodAttest28186\Model\Child\ChildWithoutNationalRegistry;
use Tactics\FodAttest28186\Model\Debtor\Debtor;
use Tactics\FodAttest28186\Model\InvoiceAgency\Company as InvoiceAgencyCompany;
use Tactics\FodAttest28186\Model\InvoiceAgency\InvoiceAgencyFactory;
use Tactics\FodAttest28186\Model\Sender\Company;
use Tactics\FodAttest28186\Model\Sender\Person;
use Tactics\FodAttest28186\Model\Sender\SenderContact;
use Tactics\FodAttest28186\Model\Tariff\Tariff;
use Tactics\FodAttest28186\Model\Tariff\TariffPeriod;
use Tactics\FodAttest28186\Model\TaxSheet\TaxSheet;
use Tactics\FodAttest28186\Model\TaxSheet\TaxSheetMap;
use Tactics\FodAttest28186\Model\TaxSheet\TaxSheetUid;
use Tactics\FodAttest28186\ValueObject\Address;
use Tactics\FodAttest28186\ValueObject\CompanyNumber;
use Tactics\FodAttest28186\ValueObject\DayOfBirth;
use Tactics\FodAttest28186\ValueObject\DivisionNumber;
use Tactics\FodAttest28186\ValueObject\NationalRegistryNumber;
use Tactics\FodAttest28186\ValueObject\PhoneNumber;
use Tactics\FodAttest28186\XmlGenerator;

final class XmlGeneratorGoldenFileTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/Fixtures';

    public function testCompanySenderWithCertifierAndDivisionProducesTheSameXmlAsThe3xLine(): void
    {
        $sender = Company::create(
            'Stad Antwerpen & Partners - Dienst Sport en Vrije Tijd Jeugdwerking',
            Address::forBelgium('Grote Markt 1 bus 3', '2000', 'Antwerpen'),
            PhoneNumber::fromString('+32 3 123 45 67'),
            'sport.administratie.jeugdwerking@antwerpen.example.be',
            CompanyNumber::fromString('0207.500.123'),
            new SenderContact('Jan Janssens', FodLanguageCode::from(FodLanguageCode::DUTCH))
        )->withDivision(DivisionNumber::from(42));

        $invoiceAgency = InvoiceAgencyCompany::create(
            'Stad Antwerpen & Partners - Dienst Sport en Vrije Tijd Jeugdwerking',
            Address::forBelgium('Grote Markt 1 bus 3', '2000', 'Antwerpen'),
            CompanyNumber::fromString('0207500123')
        )
            ->withDivision(DivisionNumber::from(42))
            ->withCertifier(Certifier::createForOpgroeienRegie());

        $belgianDebtor = Debtor::create(NationalRegistryNumber::fromString('80.03.15-077.10'))
            ->withDetails(
                'Peeters-Van Den Broeck',
                'Marie-Christine Élise',
                Address::forBelgium('Lange Leemstraat 250 "achteringang"', '2018', 'Antwerpen'),
                'Antwerpen'
            );
        $foreignDebtor = Debtor::create(NationalRegistryNumber::fromString('90412001213'))
            ->withDetails(
                'Müller',
                'Hans',
                Address::forForeign('Hauptstraße 12 <hinten>', 'D-52062', 'Aachen', FodCountryCode::from(FodCountryCode::GERMANY)),
                'Aachen'
            );
        $debtorWithoutDetails = Debtor::create(NationalRegistryNumber::fromString('85110230146'));

        $childWithRegistry = ChildWithNationalRegistry::create(
            NationalRegistryNumber::fromString('15061012360'),
            $this->dayOfBirth('2015-06-10')
        )->withDetails(
            'Peeters',
            'Lotte',
            Address::forBelgium('Lange Leemstraat 250', '2018', 'Antwerpen')
        );
        $disabledChild = ChildWithNationalRegistry::create(
            NationalRegistryNumber::fromString('17022845674'),
            $this->dayOfBirth('2017-02-28')
        )->withSevereDisability();
        $childWithoutRegistry = ChildWithoutNationalRegistry::create(
            'Müller',
            'Anna',
            Address::forForeign('Hauptstraße 12', 'D-52062', 'Aachen', FodCountryCode::from(FodCountryCode::GERMANY)),
            $this->dayOfBirth('2016-09-30')
        );

        $sheets = TaxSheetMap::create()
            ->add($this->sheet('F86-2024-1', FodSheetType::NORMAL, $belgianDebtor, $childWithRegistry, [
                ['2024-02-12', '2024-02-16', 5, 12],
                ['2024-04-02', '2024-04-05', 4, 12],
                ['2024-07-01', '2024-07-05', 5, 17],
                ['2024-07-08', '2024-07-12', 5, 17],
                ['2024-10-28', '2024-10-31', 4, 9],
            ]))
            ->add($this->sheet('F86-2024-2', FodSheetType::CHANGE, $foreignDebtor, $childWithoutRegistry, [
                ['2024-08-19', '2024-08-23', 5, 15],
            ]))
            ->add($this->sheet('F86-2024-3', FodSheetType::NORMAL, $debtorWithoutDetails, $disabledChild, [
                ['2024-12-23', '2024-12-27', 3, 11],
                ['2024-03-04', '2024-03-08', 5, 11],
            ]));

        $generator = new XmlGenerator(
            2024,
            FodFileType::from(FodFileType::TEST),
            $sender,
            FodSendCode::from(FodSendCode::ORIGINAL),
            $invoiceAgency,
            $sheets
        );

        $this->assertMatchesGoldenFile('company-sender-2024.xml', $generator->generate());
    }

    public function testPersonSenderWithoutCertifierBefore2022ProducesTheSameXmlAsThe3xLine(): void
    {
        $sender = Person::create(
            'Jan Janssens',
            Address::forBelgium('Een heel erg lange straatnaam die langer is dan 32 tekens 1', '9000', 'Gent'),
            PhoneNumber::fromString('09 234 56 78'),
            'jan@example.be',
            NationalRegistryNumber::fromString('85.11.02-301.46'),
            FodLanguageCode::from(FodLanguageCode::FRENCH)
        );

        $debtor = Debtor::create(NationalRegistryNumber::fromString('80031507710'))
            ->withDetails(
                'Janssens',
                'Piet',
                Address::forBelgium('Kerkstraat 1', '9000', 'Gent'),
                'Gent'
            );
        $child = ChildWithNationalRegistry::create(
            NationalRegistryNumber::fromString('15061012360'),
            $this->dayOfBirth('2015-06-10')
        );

        $sheets = TaxSheetMap::create()
            ->add($this->sheet('P-2021-1', FodSheetType::NORMAL, $debtor, $child, [
                ['2021-07-05', '2021-07-09', 5, 14],
            ]));

        $generator = new XmlGenerator(
            2021,
            FodFileType::from(FodFileType::FINAL),
            $sender,
            FodSendCode::from(FodSendCode::CORRECTION),
            InvoiceAgencyFactory::createFromSender($sender),
            $sheets
        );

        $this->assertMatchesGoldenFile('person-sender-2021.xml', $generator->generate());
    }

    /**
     * @param array<array{string, string, int, int}> $periods begin, end, days, daily tariff
     */
    private function sheet(string $uid, int $type, Debtor $debtor, Child $child, array $periods): TaxSheet
    {
        $sheet = TaxSheet::for(TaxSheetUid::fromString($uid), FodSheetType::from($type), $debtor, $child);
        foreach ($periods as $period) {
            list($begin, $end, $days, $tariff) = $period;
            $sheet = $sheet->add(Tariff::create(
                $days,
                $tariff,
                TariffPeriod::create($this->date($begin), $this->date($end)),
                $debtor,
                $child
            ));
        }

        return $sheet;
    }

    private function dayOfBirth(string $date): DayOfBirth
    {
        return DayOfBirth::fromDateTime($this->date($date));
    }

    private function date(string $date): DateTimeImmutable
    {
        return DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    }

    private function assertMatchesGoldenFile(string $fixture, string $xml): void
    {
        $normalised = preg_replace(
            '#<v0011_aanmaakdatum>\d{2}-\d{2}-\d{4}</v0011_aanmaakdatum>#',
            '<v0011_aanmaakdatum>CREATION-DATE</v0011_aanmaakdatum>',
            $xml
        );

        $this->assertStringEqualsFile(self::FIXTURES . '/' . $fixture, $normalised);
    }
}
