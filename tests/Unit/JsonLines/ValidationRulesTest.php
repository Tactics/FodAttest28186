<?php

namespace Tests\Unit\JsonLines;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Certifier;
use Tactics\FodAttest28186\JsonLines\Child;
use Tactics\FodAttest28186\JsonLines\Contact;
use Tactics\FodAttest28186\JsonLines\DuplicateKeyException;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\InvalidResource;
use Tactics\FodAttest28186\JsonLines\JsonLinesExport;
use Tactics\FodAttest28186\JsonLines\JsonLinesExporter;
use Tactics\FodAttest28186\JsonLines\Organisator;
use Tactics\FodAttest28186\JsonLines\Periode;
use Tactics\FodAttest28186\JsonLines\Reason;
use Tactics\FodAttest28186\JsonLines\Schuldenaar;
use Tactics\FodAttest28186\JsonLines\ValidationReport;

final class ValidationRulesTest extends TestCase
{
    private const OTHER_VALID_NATIONAL_NUMBER = '99090999801';
    private const VALID_BIS_NUMBER = '85473000149';
    private const BAD_CHECKSUM = '99090999998';

    /**
     * @return array<string, array{FiscaalAttest, string}>
     */
    public function invalidAttests(): array
    {
        return [
            'from after to' => [self::withPeriode('2026-07-10', '2026-07-06', 1, null, '10.00'), Reason::PERIODE_DATES_REVERSED],
            'zero days' => [self::withPeriode('2026-07-06', '2026-07-10', 0, null, '10.00'), Reason::PERIODE_DAYS_BELOW_ONE],
            'negative days' => [self::withPeriode('2026-07-06', '2026-07-10', -2, null, '10.00'), Reason::PERIODE_DAYS_BELOW_ONE],
            'more days than calendar days' => [self::withPeriode('2026-07-06', '2026-07-06', 2, null, '10.00'), Reason::PERIODE_DAYS_EXCEED_PERIODE],
            'half day rounded up past the periode' => [self::withPeriode('2026-07-06', '2026-07-07', '2.5', null, '10.00'), Reason::PERIODE_DAYS_EXCEED_PERIODE],
            'zero amount' => [self::withPeriode('2026-07-06', '2026-07-10', 5, null, '0'), Reason::PERIODE_AMOUNT_NOT_POSITIVE],
            'negative amount' => [self::withPeriode('2026-07-06', '2026-07-10', 5, null, '-1.00'), Reason::PERIODE_AMOUNT_NOT_POSITIVE],
            'negative day rate' => [self::withPeriode('2026-07-06', '2026-07-10', 5, '-0.01', '10.00'), Reason::PERIODE_DAY_RATE_BELOW_MINIMUM],
            'amount above (rate + 0.01) x days' => [self::withPeriode('2026-07-06', '2026-07-10', 5, '10.00', '50.06'), Reason::PERIODE_AMOUNT_ABOVE_DAY_RATE],
            'child and schuldenaar share a national number' => [
                self::attest(['child' => self::child('C-1', '99090999997')]),
                Reason::NATIONAL_NUMBERS_NOT_DISTINCT,
            ],
            'person organisator shares the child national number' => [
                self::attest(['organisator' => self::personOrganisator('00000000128')]),
                Reason::NATIONAL_NUMBERS_NOT_DISTINCT,
            ],
            'child national number checksum' => [self::attest(['child' => self::child('C-1', self::BAD_CHECKSUM)]), Reason::NATIONAL_NUMBER_INVALID],
            'schuldenaar national number checksum' => [
                self::attest(['schuldenaar' => self::schuldenaar(self::BAD_CHECKSUM)]),
                Reason::NATIONAL_NUMBER_INVALID,
            ],
            'national number with an impossible month' => [
                self::attest(['schuldenaar' => self::schuldenaar('85133000197')]),
                Reason::NATIONAL_NUMBER_INVALID,
            ],
            'national number too short' => [self::attest(['schuldenaar' => self::schuldenaar('9909099999')]), Reason::NATIONAL_NUMBER_INVALID],
            'child without national number and birth date' => [
                self::attest(['child' => new Child('C-1', null, 'Peeters', 'Lotte', null, self::home())]),
                Reason::CHILD_IDENTIFICATION_INCOMPLETE,
            ],
            'child without national number and first name' => [
                self::attest(['child' => new Child('C-1', null, 'Peeters', null, new DateTimeImmutable('2019-05-01'), self::home())]),
                Reason::CHILD_IDENTIFICATION_INCOMPLETE,
            ],
            'child without national number and postcode' => [
                self::attest(['child' => new Child('C-1', null, 'Peeters', 'Lotte', new DateTimeImmutable('2019-05-01'), new Address('Voorbeeldstraat', '12', null, null, 'Antwerpen', 'BE'))]),
                Reason::CHILD_IDENTIFICATION_INCOMPLETE,
            ],
            'schuldenaar without national number and last name' => [
                self::attest(['schuldenaar' => new Schuldenaar('P-1', null, null, 'An', self::home())]),
                Reason::SCHULDENAAR_IDENTIFICATION_INCOMPLETE,
            ],
            'schuldenaar without national number and address' => [
                self::attest(['schuldenaar' => new Schuldenaar('P-1', null, 'Peeters', 'An', null)]),
                Reason::SCHULDENAAR_IDENTIFICATION_INCOMPLETE,
            ],
            'country missing on a given address' => [
                self::attest(['schuldenaar' => ModelFixtures::schuldenaar('P-1', new Address('Voorbeeldstraat', '12', null, '2000', 'Antwerpen', ''))]),
                Reason::ADDRESS_COUNTRY_MISSING,
            ],
            'unknown country' => [
                self::attest(['schuldenaar' => ModelFixtures::schuldenaar('P-1', new Address('Street', '1', null, '1000', 'City', 'ZZ'))]),
                Reason::ADDRESS_COUNTRY_UNKNOWN,
            ],
            'address field too long' => [
                self::attest(['schuldenaar' => ModelFixtures::schuldenaar('P-1', new Address('Voorbeeldstraat', str_repeat('1', 21), null, '2000', 'Antwerpen', 'BE'))]),
                Reason::ADDRESS_FIELD_TOO_LONG,
            ],
            'more than 5 first names' => [
                self::attest(['schuldenaar' => new Schuldenaar('P-1', '99090999997', 'Peeters', ['A', 'B', 'C', 'D', 'E', 'F'], self::home())]),
                Reason::NAMES_INVALID,
            ],
            'last name longer than 50 characters' => [
                self::attest(['child' => new Child('C-1', '00000000128', str_repeat('é', 51), 'Lotte', null, self::home())]),
                Reason::NAMES_INVALID,
            ],
            'fiche key longer than 255 characters' => [ModelFixtures::attest(str_repeat('K', 254), [ModelFixtures::oneWeek()]), Reason::KEY_TOO_LONG],
            'child key longer than 255 characters' => [self::attest(['child' => self::child(str_repeat('C', 256), '00000000128')]), Reason::KEY_TOO_LONG],
            'empty schuldenaar key' => [self::attest(['schuldenaar' => new Schuldenaar('', '99090999997', 'Peeters', 'An', self::home())]), Reason::KEY_EMPTY],
            'certification code out of range' => [
                ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()])->withCertification('5', null),
                Reason::CERTIFICATION_CODE_INVALID,
            ],
            'certification dates reversed' => [
                ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()])
                    ->withCertification('1', null, new DateTimeImmutable('2026-12-31'), new DateTimeImmutable('2026-01-01')),
                Reason::CERTIFICATION_DATES_REVERSED,
            ],
        ];
    }

    /**
     * @dataProvider invalidAttests
     */
    public function testAnAttestBreakingABlockingRuleIsSkippedWithItsReason(FiscaalAttest $attest, string $expectedCode): void
    {
        $export = $this->export([$attest]);

        $this->assertSame('', $export->content());
        $this->assertContains($expectedCode, $this->skipCodes($export, $attest->keyBase()));
    }

    /**
     * @return array<string, array{FiscaalAttest}>
     */
    public function validAttests(): array
    {
        return [
            'from equals to with 1 day' => [self::withPeriode('2026-07-06', '2026-07-06', 1, null, '10.00')],
            'days equal the calendar days, inclusive' => [self::withPeriode('2026-07-06', '2026-07-10', 5, null, '10.00')],
            'half day rounded up within the periode' => [self::withPeriode('2026-07-06', '2026-07-06', '0.5', null, '8.65')],
            'smallest amount' => [self::withPeriode('2026-07-06', '2026-07-10', 5, null, '0.01')],
            'smallest day rate' => [self::withPeriode('2026-07-06', '2026-07-06', 1, '0.01', '0.02')],
            'amount equal to (rate + 0.01) x days' => [self::withPeriode('2026-07-06', '2026-07-10', 5, '10.00', '50.05')],
            'day rate 0 means no day rate' => [self::withPeriode('2026-07-06', '2026-07-10', 5, '0.00', '50.00')],
            'distinct national numbers with a person organisator' => [self::attest(['organisator' => self::personOrganisator(self::OTHER_VALID_NATIONAL_NUMBER)])],
            'valid BIS number' => [self::attest(['schuldenaar' => self::schuldenaar(self::VALID_BIS_NUMBER)])],
            'child without national number but fully identified' => [
                self::attest(['child' => new Child('C-1', null, 'Peeters', 'Lotte', new DateTimeImmutable('2019-05-01'), new Address('Voorbeeldstraat', null, null, '2000', 'Antwerpen', 'BE'))]),
            ],
            'schuldenaar without national number but with last name and full address' => [
                self::attest(['schuldenaar' => new Schuldenaar('P-1', null, 'Peeters', null, self::home())]),
            ],
            'child with national number only' => [self::attest(['child' => new Child('C-1', '00000000128', null, null, null, null)])],
            'empty address is no address' => [self::attest(['child' => new Child('C-1', '00000000128', 'Peeters', 'Lotte', null, new Address(null, ' ', null, null, null, ''))])],
            'fiche key of exactly 255 characters' => [ModelFixtures::attest(str_repeat('K', 253), [ModelFixtures::oneWeek()])],
            'resource key of exactly 255 characters' => [self::attest(['child' => self::child(str_repeat('C', 255), '00000000128')])],
            'five names of 50 characters' => [
                self::attest(['schuldenaar' => new Schuldenaar('P-1', '99090999997', array_fill(0, 5, str_repeat('é', 50)), 'An', self::home())]),
            ],
            'certification code and dates' => [
                ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()])
                    ->withCertification('4', null, new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-01-01')),
            ],
        ];
    }

    /**
     * @dataProvider validAttests
     */
    public function testAnAttestThatMeetsTheRulesIsWritten(FiscaalAttest $attest): void
    {
        $export = $this->export([$attest]);

        $this->assertFalse($export->report()->hasSkippedAttests(), implode(', ', $this->skipCodes($export, $attest->keyBase())));
        $this->assertNotSame([], $export->ficheKeys());
    }

    public function testADayRateOfZeroIsNotWritten(): void
    {
        $export = $this->export([self::withPeriode('2026-07-06', '2026-07-10', 5, '0', '50.00')]);

        $this->assertStringContainsString('{"2055":"2026-07-06","2056":"2026-07-10","2110":5,"2060":50.00}', $export->content());
    }

    /**
     * @return array<string, array{Organisator, string}>
     */
    public function invalidOrganisators(): array
    {
        $antwerpen = new Address('Grote Markt', '1', null, '2000', 'Antwerpen', 'BE');

        return [
            'organisation without KBO' => [Organisator::organisation('ORG-1', '', 'Stad', $antwerpen), Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE],
            'organisation with a malformed KBO' => [Organisator::organisation('ORG-1', '2308357159', 'Stad', $antwerpen), Reason::COMPANY_NUMBER_INVALID],
            'organisation without address' => [Organisator::organisation('ORG-1', '0308357159', 'Stad', null), Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE],
            'organisation without municipality' => [
                Organisator::organisation('ORG-1', '0308357159', 'Stad', new Address('Grote Markt', '1', null, '2000', null, 'BE')),
                Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE,
            ],
            'organisation without name' => [Organisator::organisation('ORG-1', '0308357159', ' ', $antwerpen), Reason::ORGANISATION_NAME_MISSING],
            'organisation with a malformed legal form' => [Organisator::organisation('ORG-1', '0308357159', 'Stad', $antwerpen)->withLegalForm('vzw'), Reason::LEGAL_FORM_INVALID],
            'organisation with an unknown country' => [
                Organisator::organisation('ORG-1', '0308357159', 'Stad', new Address('Grote Markt', '1', null, '2000', 'Antwerpen', 'XX')),
                Reason::ADDRESS_COUNTRY_UNKNOWN,
            ],
            'organisation key longer than 255 characters' => [Organisator::organisation(str_repeat('O', 256), '0308357159', 'Stad', $antwerpen), Reason::KEY_TOO_LONG],
            'person without national number' => [Organisator::person('ORG-1', '', 'Janssens', 'Jan', $antwerpen), Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE],
            'person with a bad checksum' => [Organisator::person('ORG-1', self::BAD_CHECKSUM, 'Janssens', 'Jan', $antwerpen), Reason::NATIONAL_NUMBER_INVALID],
            'person without last name' => [
                Organisator::person('ORG-1', self::OTHER_VALID_NATIONAL_NUMBER, null, 'Jan', $antwerpen),
                Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE,
            ],
        ];
    }

    /**
     * @dataProvider invalidOrganisators
     */
    public function testAnInvalidOrganisatorSkipsAllItsAttestsAndIsReportedOnce(Organisator $organisator, string $expectedCode): void
    {
        $attests = [
            new FiscaalAttest('F86-1', $organisator, ModelFixtures::schuldenaar(), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2', ModelFixtures::organisator('ORG-OK'), ModelFixtures::schuldenaar(), ModelFixtures::child('C-2'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-3', $organisator, ModelFixtures::schuldenaar(), ModelFixtures::child('C-3'), [ModelFixtures::oneWeek()]),
        ];

        $export = $this->export($attests);
        $report = $export->report();

        $this->assertSame(['F86-2-1'], $export->ficheKeys());
        $this->assertSame([Reason::ORGANISATOR_INVALID], $this->skipCodes($export, 'F86-1'));
        $this->assertSame([Reason::ORGANISATOR_INVALID], $this->skipCodes($export, 'F86-3'));
        $this->assertCount(1, $report->invalidResources());
        $invalid = $report->invalidResources()[0];
        $this->assertSame(['organisator', $organisator->key(), ['F86-1', 'F86-3']], [$invalid->role(), $invalid->key(), $invalid->skippedKeyBases()]);
        $this->assertContains($expectedCode, self::codes($invalid->reasons()));
        $this->assertStringNotContainsString('"' . $organisator->key() . '"', $export->content());
    }

    /**
     * @return array<string, array{Organisator}>
     */
    public function validOrganisators(): array
    {
        $antwerpen = new Address('Grote Markt', null, null, '2000', 'Antwerpen', 'BE');

        return [
            'organisation with KBO, name and full address' => [Organisator::organisation('ORG-1', '0308.357.159', 'Stad', $antwerpen)->withLegalForm('OTHER')],
            'organisation with a foreign KBO' => [Organisator::organisation('ORG-1', '9308357159', ['fr' => 'Ville'], $antwerpen)],
            'person with national number, last name and full address' => [
                Organisator::person('ORG-1', self::OTHER_VALID_NATIONAL_NUMBER, 'Janssens', null, $antwerpen),
            ],
        ];
    }

    /**
     * @dataProvider validOrganisators
     */
    public function testAValidOrganisatorIsWritten(Organisator $organisator): void
    {
        $export = $this->export([new FiscaalAttest('F86-1', $organisator, ModelFixtures::schuldenaar(), ModelFixtures::child(), [ModelFixtures::oneWeek()])]);

        $this->assertTrue($export->report()->isClean());
        $this->assertSame([], $export->report()->invalidResources());
    }

    public function testAnInvalidCertifierSkipsItsAttestsAndIsReportedOnce(): void
    {
        $noName = new Certifier('CERT-1', '0886886638', ' ', new Address('Hallepoortlaan', '27', null, '1060', 'Sint-Gillis', 'BE'));
        $valid = new Certifier('CERT-2', '0886886638', 'Kind en Gezin', null);
        $attests = [
            ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()])->withCertification('1', $noName),
            ModelFixtures::attest('F86-2', [ModelFixtures::oneWeek()])->withCertification('1', $valid),
            ModelFixtures::attest('F86-3', [ModelFixtures::oneWeek()])->withCertification('1', $noName),
        ];

        $export = $this->export($attests);

        $this->assertSame(['F86-2-1'], $export->ficheKeys());
        $this->assertSame([Reason::CERTIFIER_INVALID], $this->skipCodes($export, 'F86-1'));
        $invalid = $export->report()->invalidResources();
        $this->assertCount(1, $invalid);
        $this->assertSame(['certifier', 'CERT-1', ['F86-1', 'F86-3']], [$invalid[0]->role(), $invalid[0]->key(), $invalid[0]->skippedKeyBases()]);
        $this->assertSame([Reason::ORGANISATION_NAME_MISSING], self::codes($invalid[0]->reasons()));
        $this->assertStringNotContainsString('"CERT-1"', $export->content());
    }

    /**
     * @return array<string, array{Contact, string}>
     */
    public function invalidContacts(): array
    {
        return [
            'empty key' => [new Contact('', 'belcotax@example.org', 'nl'), Reason::KEY_EMPTY],
            'key longer than 255 characters' => [new Contact(str_repeat('C', 256), 'belcotax@example.org', 'nl'), Reason::KEY_TOO_LONG],
            'e-mail missing' => [new Contact('CONTACT-1', '', 'nl'), Reason::CONTACT_EMAIL_INVALID],
            'e-mail malformed' => [new Contact('CONTACT-1', 'belcotax@example', 'nl'), Reason::CONTACT_EMAIL_INVALID],
            'language not nl, fr or de' => [new Contact('CONTACT-1', 'belcotax@example.org', 'en'), Reason::CONTACT_LANGUAGE_INVALID],
            'phone without international prefix' => [new Contact('CONTACT-1', 'belcotax@example.org', 'nl', null, null, '0470123456'), Reason::CONTACT_PHONE_INVALID],
            'first name longer than 50 characters' => [new Contact('CONTACT-1', 'belcotax@example.org', 'nl', str_repeat('x', 51)), Reason::NAMES_INVALID],
        ];
    }

    /**
     * @dataProvider invalidContacts
     */
    public function testAnInvalidContactSkipsEveryAttestAndNothingIsWritten(Contact $contact, string $expectedCode): void
    {
        $export = $this->export([ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()]), ModelFixtures::attest('F86-2', [ModelFixtures::oneWeek()])], $contact);

        $this->assertSame('', $export->content());
        $this->assertSame([Reason::CONTACT_INVALID], $this->skipCodes($export, 'F86-2'));
        $invalid = $export->report()->invalidResources();
        $this->assertCount(1, $invalid);
        $this->assertSame(['contact', ['F86-1', 'F86-2']], [$invalid[0]->role(), $invalid[0]->skippedKeyBases()]);
        $this->assertContains($expectedCode, self::codes($invalid[0]->reasons()));
    }

    public function testAValidContactWithAllFieldsIsWritten(): void
    {
        $contact = new Contact('CONTACT-1', 'belcotax.team@example.org', 'fr', ['Anne', 'Marie'], 'Dupont', '+32470123456', '+3232000000');

        $export = $this->export([ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()])], $contact);

        $this->assertTrue($export->report()->isClean());
    }

    public function testEveryReasonOfASkippedAttestIsReported(): void
    {
        $attest = new FiscaalAttest(
            'F86-1',
            ModelFixtures::organisator(),
            new Schuldenaar('P-1', null, null, 'An', null),
            self::child('C-1', self::BAD_CHECKSUM),
            [
                new Periode(new DateTimeImmutable('2026-07-10'), new DateTimeImmutable('2026-07-06'), 1, null, '10.00'),
                new Periode(new DateTimeImmutable('2026-08-03'), new DateTimeImmutable('2026-08-03'), 1, '10.00', '0'),
            ]
        );

        $codes = $this->skipCodes($this->export([$attest]), 'F86-1');

        sort($codes);
        $this->assertSame([
            Reason::NATIONAL_NUMBER_INVALID,
            Reason::PERIODE_AMOUNT_NOT_POSITIVE,
            Reason::PERIODE_DATES_REVERSED,
            Reason::SCHULDENAAR_IDENTIFICATION_INCOMPLETE,
        ], $codes);
    }

    public function testWarningsAreReportedWithoutSkipping(): void
    {
        $attest = new FiscaalAttest(
            'F86-1',
            ModelFixtures::organisator(),
            new Schuldenaar('P-1', null, 'Peeters', 'An', self::home()),
            new Child('C-1', null, 'Peeters', 'Lotte', new DateTimeImmutable('2019-05-01'), self::home()),
            [
                new Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), 5, null, '86.51'),
                new Periode(new DateTimeImmutable('2026-08-03'), new DateTimeImmutable('2026-08-03'), 1, '0', '17.31'),
                new Periode(new DateTimeImmutable('2026-08-10'), new DateTimeImmutable('2026-08-14'), 5, null, '86.50'),
                new Periode(new DateTimeImmutable('2026-08-17'), new DateTimeImmutable('2026-08-21'), 5, '20.00', '100.00'),
            ]
        );

        $export = $this->export([$attest]);
        $warnings = $export->report()->warningsFor('F86-1');

        $this->assertSame(['F86-1-1'], $export->ficheKeys());
        $this->assertFalse($export->report()->hasSkippedAttests());
        $this->assertSame([
            Reason::DAY_RATE_MISSING,
            Reason::DAY_RATE_MISSING,
            Reason::CHILD_NATIONAL_NUMBER_MISSING,
            Reason::SCHULDENAAR_NATIONAL_NUMBER_MISSING,
        ], array_map(static function ($warning): string {
            return $warning->reason()->code();
        }, $warnings));
        $this->assertSame(
            'Periode 2026-07-06 to 2026-07-10: the amount (86.51) is more than 17.30 per day but no day rate is given',
            $warnings[0]->reason()->message()
        );
    }

    public function testAResourceUsedOnlyBySkippedAttestsIsNotWritten(): void
    {
        $attests = [
            new FiscaalAttest('F86-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1'), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1'), self::child('C-BAD', self::BAD_CHECKSUM), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-3', ModelFixtures::organisator(), self::schuldenaar(self::BAD_CHECKSUM, 'P-BAD'), ModelFixtures::child('C-3'), [ModelFixtures::oneWeek()]),
        ];

        $records = ExportedLines::all($this->export($attests));

        $this->assertSame(['C-SPORT', 'ORG-12', 'P-1', 'C-1', 'F86-1-1'], array_column($records, 'k'));
    }

    public function testADuplicateKeyIsStillAnExceptionWhenTheAttestIsSkipped(): void
    {
        $attests = [
            ModelFixtures::attest('F86-1', [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar(), self::child('C-BAD', self::BAD_CHECKSUM), [ModelFixtures::oneWeek()]),
        ];

        $this->expectException(DuplicateKeyException::class);

        $this->export($attests);
    }

    public function testReportMessagesNeverContainNationalNumbers(): void
    {
        $attests = [
            self::attest(['child' => self::child('C-1', '99090999997')], 'F86-1'),
            self::attest(['child' => self::child('C-2', self::BAD_CHECKSUM)], 'F86-2'),
            new FiscaalAttest('F86-X', Organisator::person('ORG-P', '85473000248', 'Janssens', 'Jan', null), ModelFixtures::schuldenaar(), ModelFixtures::child('C-3'), [ModelFixtures::oneWeek()]),
        ];
        $export = $this->export($attests);

        $texts = [];
        foreach ($export->report()->skippedAttests() as $skipped) {
            foreach ($skipped->reasons() as $reason) {
                $texts[] = $reason->message() . implode(' ', $reason->parameters());
            }
        }
        foreach ($export->report()->invalidResources() as $resource) {
            foreach ($resource->reasons() as $reason) {
                $texts[] = $reason->message() . implode(' ', $reason->parameters());
            }
        }

        $this->assertCount(3, $export->report()->skippedAttests());
        foreach (['99090999997', self::BAD_CHECKSUM, '85473000248', '00000000128'] as $nationalNumber) {
            $this->assertStringNotContainsString($nationalNumber, implode("\n", $texts));
        }
    }

    public function testAMixedFileWritesTheValidAttestsAndReportsTheInvalidOnes(): void
    {
        $attests = [
            ModelFixtures::attest('F86-2026-1', [ModelFixtures::oneWeek()]),
            self::withPeriode('2026-07-10', '2026-07-06', 1, null, '10.00', 'F86-2026-2'),
            new FiscaalAttest(
                'F86-2026-3',
                ModelFixtures::organisator(),
                new Schuldenaar('P-3', null, 'Janssens', 'Jan', new Address('Kerkstraat', '3', null, '9000', 'Gent', 'BE')),
                new Child('C-3', null, 'Janssens', 'Mila', new DateTimeImmutable('2020-02-29'), new Address('Kerkstraat', '3', null, '9000', 'Gent', 'BE')),
                [new Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), '4.5', '0', '90.50')]
            ),
            new FiscaalAttest('F86-2026-4', Organisator::organisation('ORG-NO-KBO', '', 'Stad', null), ModelFixtures::schuldenaar(), ModelFixtures::child('C-4'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest('F86-2026-5', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-5', new Address('Street', '1', null, '1000', 'City', 'ZZ')), ModelFixtures::child('C-5'), [ModelFixtures::oneWeek()]),
        ];

        $export = $this->export($attests);
        $report = $export->report();

        $this->assertStringEqualsFile(__DIR__ . '/../Fixtures/mixed-281-86-2026.jsonl', $export->content());
        $this->assertSame(['F86-2026-1-1', 'F86-2026-3-1'], $export->ficheKeys());
        $this->assertSame(['F86-2026-2', 'F86-2026-4', 'F86-2026-5'], array_map(static function ($skipped): string {
            return $skipped->keyBase();
        }, $report->skippedAttests()));
        $this->assertSame([Reason::PERIODE_DATES_REVERSED], $this->skipCodes($export, 'F86-2026-2'));
        $this->assertSame([Reason::ORGANISATOR_INVALID], $this->skipCodes($export, 'F86-2026-4'));
        $this->assertSame([Reason::ADDRESS_COUNTRY_UNKNOWN], $this->skipCodes($export, 'F86-2026-5'));
        $this->assertSame([Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE], self::codes($report->invalidResources()[0]->reasons()));
        $this->assertSame(
            'The organisator is missing: company number, street, postcode, municipality, country',
            $report->invalidResources()[0]->reasons()[0]->message()
        );
        $this->assertSame(
            [Reason::DAY_RATE_MISSING, Reason::CHILD_NATIONAL_NUMBER_MISSING, Reason::SCHULDENAAR_NATIONAL_NUMBER_MISSING],
            array_map(static function ($warning): string {
                return $warning->reason()->code();
            }, $report->warningsFor('F86-2026-3'))
        );
    }

    public function testListParametersAreMachineTokensWithAReadableMessage(): void
    {
        $attests = [
            self::attest(['child' => new Child('C-X', null, null, 'Lotte', null, null)], 'F86-1'),
            self::attest(['schuldenaar' => new Schuldenaar('P-2', null, null, 'An', new Address(null, '12', null, '2000', null, 'BE'))], 'F86-2'),
            self::attest(['child' => self::child('C-3', '99090999997')], 'F86-3'),
            new FiscaalAttest('F86-4', Organisator::organisation('ORG-NO-KBO', '', 'Stad', null), ModelFixtures::schuldenaar(), ModelFixtures::child('C-4'), [ModelFixtures::oneWeek()]),
        ];

        $report = $this->export($attests)->report();

        $child = $report->skippedAttest('F86-1')->reasons()[0];
        $this->assertSame(['missing' => 'last_name,birth_date,street,postcode,municipality,country'], $child->parameters());
        $this->assertSame('The child has no national number and is missing: last name, birth date, street, postcode, municipality, country', $child->message());
        $schuldenaar = $report->skippedAttest('F86-2')->reasons()[0];
        $this->assertSame(['missing' => 'last_name,street,municipality'], $schuldenaar->parameters());
        $roles = $report->skippedAttest('F86-3')->reasons()[0];
        $this->assertSame(['roles' => 'child,schuldenaar'], $roles->parameters());
        $this->assertSame('The child and schuldenaar have the same national number', $roles->message());
        $organisator = $report->invalidResources()[0]->reasons()[0];
        $this->assertSame(['missing' => 'company_number,street,postcode,municipality,country'], $organisator->parameters());
    }

    public function testTheNamesFieldIsAMachineToken(): void
    {
        $attest = self::attest(['schuldenaar' => new Schuldenaar('P-1', '99090999997', 'Peeters', ['A', 'B', 'C', 'D', 'E', 'F'], self::home())]);

        $reason = $this->export([$attest])->report()->skippedAttest('F86-1')->reasons()[0];

        $this->assertSame('first_names', $reason->parameters()['field']);
        $this->assertSame('The first names of the schuldenaar must be at most 5 names of at most 50 characters each', $reason->message());
    }

    public function testAnInvalidContactIsReportedWithoutAttests(): void
    {
        $report = $this->export([], new Contact('CONTACT-1', '', 'nl'))->report();

        $invalid = $report->invalidResources();
        $this->assertCount(1, $invalid);
        $this->assertSame(['contact', 'CONTACT-1', []], [$invalid[0]->role(), $invalid[0]->key(), $invalid[0]->skippedKeyBases()]);
        $this->assertSame([Reason::CONTACT_EMAIL_INVALID], self::codes($invalid[0]->reasons()));
        $this->assertFalse($report->isClean());
    }

    public function testAReportWithOnlyInvalidResourcesIsNotClean(): void
    {
        $report = new ValidationReport([], [new InvalidResource(InvalidResource::CONTACT, 'CONTACT-1', [Reason::of(Reason::CONTACT_EMAIL_INVALID)], [])], []);

        $this->assertFalse($report->isClean());
    }

    /**
     * @return array<string, array{string, string, int, bool}>
     */
    public function periodesAcrossDaylightSavingTime(): array
    {
        return [
            'spring forward, all days' => ['2026-03-27', '2026-03-30', 4, true],
            'spring forward, one day too many' => ['2026-03-27', '2026-03-30', 5, false],
            'fall back, all days' => ['2026-10-23', '2026-10-26', 4, true],
            'fall back, one day too many' => ['2026-10-23', '2026-10-26', 5, false],
        ];
    }

    /**
     * @dataProvider periodesAcrossDaylightSavingTime
     */
    public function testCalendarDaysAcrossADaylightSavingTimeChange(string $from, string $to, int $days, bool $valid): void
    {
        $defaultTimezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Brussels');
        try {
            $brussels = new DateTimeZone('Europe/Brussels');
            $periode = new Periode(new DateTimeImmutable($from . ' 23:30', $brussels), new DateTimeImmutable($to . ' 00:15', $brussels), $days, null, '10.00');
            $export = $this->export([ModelFixtures::attest('F86-1', [$periode])]);
        } finally {
            date_default_timezone_set($defaultTimezone);
        }

        if ($valid) {
            $this->assertFalse($export->report()->hasSkippedAttests(), implode(', ', $this->skipCodes($export, 'F86-1')));

            return;
        }
        $reason = $export->report()->skippedAttest('F86-1')->reasons()[0];
        $this->assertSame(Reason::PERIODE_DAYS_EXCEED_PERIODE, $reason->code());
        $this->assertSame('4', $reason->parameters()['calendarDays']);
    }

    public function testAResourceSharedByAValidAndASkippedAttestIsWrittenOnce(): void
    {
        $attests = [
            new FiscaalAttest('F86-1', ModelFixtures::organisator(), ModelFixtures::schuldenaar('P-1'), ModelFixtures::child('C-1'), [ModelFixtures::oneWeek()]),
            new FiscaalAttest(
                'F86-2',
                ModelFixtures::organisator(),
                ModelFixtures::schuldenaar('P-1'),
                ModelFixtures::child('C-2'),
                [new Periode(new DateTimeImmutable('2026-07-10'), new DateTimeImmutable('2026-07-06'), 1, null, '10.00')]
            ),
        ];

        $export = $this->export($attests);
        $keys = array_column(ExportedLines::all($export), 'k');

        $this->assertSame(['C-SPORT', 'ORG-12', 'P-1', 'C-1', 'F86-1-1'], $keys);
        $this->assertSame(['F86-1-1'], $export->ficheKeys());
        $this->assertSame([Reason::PERIODE_DATES_REVERSED], $this->skipCodes($export, 'F86-2'));
    }

    /**
     * @param FiscaalAttest[] $attests
     */
    private function export(array $attests, ?Contact $contact = null): JsonLinesExport
    {
        return (new JsonLinesExporter())->export($contact ?: ModelFixtures::contact(), $attests);
    }

    /**
     * @return string[]
     */
    private function skipCodes(JsonLinesExport $export, string $keyBase): array
    {
        $skipped = $export->report()->skippedAttest($keyBase);

        return $skipped === null ? [] : self::codes($skipped->reasons());
    }

    /**
     * @param Reason[] $reasons
     *
     * @return string[]
     */
    private static function codes(array $reasons): array
    {
        return array_map(static function (Reason $reason): string {
            return $reason->code();
        }, $reasons);
    }

    /**
     * @param array<string, mixed> $parts
     */
    private static function attest(array $parts, string $keyBase = 'F86-1'): FiscaalAttest
    {
        return new FiscaalAttest(
            $keyBase,
            $parts['organisator'] ?? ModelFixtures::organisator(),
            $parts['schuldenaar'] ?? ModelFixtures::schuldenaar(),
            $parts['child'] ?? ModelFixtures::child(),
            [ModelFixtures::oneWeek()]
        );
    }

    /**
     * @param string|int $days
     * @param string|int|null $dayRate
     */
    private static function withPeriode(string $from, string $to, $days, $dayRate, string $amount, string $keyBase = 'F86-1'): FiscaalAttest
    {
        return ModelFixtures::attest($keyBase, [new Periode(new DateTimeImmutable($from), new DateTimeImmutable($to), $days, $dayRate, $amount)]);
    }

    private static function child(string $key, string $nationalNumber): Child
    {
        return new Child($key, $nationalNumber, 'Peeters', 'Lotte', null, self::home());
    }

    private static function schuldenaar(string $nationalNumber, string $key = 'P-1'): Schuldenaar
    {
        return new Schuldenaar($key, $nationalNumber, 'Peeters', 'An', self::home());
    }

    private static function personOrganisator(string $nationalNumber): Organisator
    {
        return Organisator::person('ORG-P', $nationalNumber, 'Janssens', 'Jan', new Address('Grote Markt', '1', null, '2000', 'Antwerpen', 'BE'));
    }

    private static function home(): Address
    {
        return new Address('Voorbeeldstraat', '12', null, '2000', 'Antwerpen', 'BE');
    }
}
