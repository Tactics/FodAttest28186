<?php

namespace Tests\Unit\JsonLines;

use DateTimeImmutable;
use Tactics\FodAttest28186\JsonLines\Address;
use Tactics\FodAttest28186\JsonLines\Child;
use Tactics\FodAttest28186\JsonLines\Contact;
use Tactics\FodAttest28186\JsonLines\FiscaalAttest;
use Tactics\FodAttest28186\JsonLines\Organisator;
use Tactics\FodAttest28186\JsonLines\Periode;
use Tactics\FodAttest28186\JsonLines\Schuldenaar;

final class ModelFixtures
{
    public static function contact(): Contact
    {
        return new Contact('C-SPORT', 'belcotax@example.org', 'nl', 'Sportdienst');
    }

    public static function organisator(string $key = 'ORG-12'): Organisator
    {
        return Organisator::organisation(
            $key,
            '0308357159',
            'Stad Voorbeeld - Sportdienst',
            new Address('Grote Markt', '1', null, '2000', 'Antwerpen', 'BE')
        );
    }

    public static function schuldenaar(string $key = 'P-1', ?Address $address = null): Schuldenaar
    {
        return new Schuldenaar(
            $key,
            '99090999997',
            'Peeters',
            'An',
            $address ?: new Address('Voorbeeldstraat', '12', null, '2000', 'Antwerpen', 'BE')
        );
    }

    public static function child(string $key = 'C-1'): Child
    {
        return new Child(
            $key,
            '00000000128',
            'Peeters',
            'Lotte',
            new DateTimeImmutable('2019-05-01'),
            new Address('Voorbeeldstraat', '12', null, '2000', 'Antwerpen', 'BE')
        );
    }

    /**
     * @param Periode[] $periodes
     */
    public static function attest(string $keyBase, array $periodes): FiscaalAttest
    {
        return new FiscaalAttest($keyBase, self::organisator(), self::schuldenaar(), self::child(), $periodes);
    }

    public static function oneWeek(): Periode
    {
        return new Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), 5, '15.00', '75.00');
    }
}
