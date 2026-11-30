<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * @internal Maps the model to Belcotax records. Empty values are left out, as Belcotax requires.
 * An unknown country is kept as given so records can still be compared for key uniqueness; the validation step
 * guarantees such a record is never written.
 */
final class RecordMapper
{
    private const DATE = 'Y-m-d';

    /** @return array<string, mixed> */
    public static function contact(Contact $contact): array
    {
        return self::withoutEmpty([
            '$s' => SchemaVersion::CONTACT,
            'k' => $contact->key(),
            'fn' => $contact->firstNames(),
            'ln' => $contact->lastNames(),
            'e' => $contact->email(),
            'p' => self::withoutEmpty(['m' => $contact->mobilePhone(), 'l' => $contact->landlinePhone()]),
            'l' => $contact->language(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function organisator(Organisator $organisator): array
    {
        if ($organisator->isPerson()) {
            return self::person(
                $organisator->key(),
                $organisator->nationalNumber(),
                $organisator->firstNames(),
                $organisator->lastNames(),
                null,
                $organisator->address()
            );
        }

        return self::organisation(
            $organisator->key(),
            $organisator->companyNumber(),
            $organisator->names(),
            $organisator->legalForm(),
            $organisator->address()
        );
    }

    /** @return array<string, mixed> */
    public static function certifier(Certifier $certifier): array
    {
        return self::organisation(
            $certifier->key(),
            $certifier->companyNumber(),
            $certifier->names(),
            null,
            $certifier->address()
        );
    }

    /** @return array<string, mixed> */
    public static function schuldenaar(Schuldenaar $schuldenaar): array
    {
        return self::person(
            $schuldenaar->key(),
            $schuldenaar->nationalNumber(),
            $schuldenaar->firstNames(),
            $schuldenaar->lastNames(),
            null,
            $schuldenaar->address()
        );
    }

    /** @return array<string, mixed> */
    public static function child(Child $child): array
    {
        $birthDate = $child->birthDate();

        return self::person(
            $child->key(),
            $child->nationalNumber(),
            $child->firstNames(),
            $child->lastNames(),
            $birthDate === null ? null : $birthDate->format(self::DATE),
            $child->address()
        );
    }

    /** @return array<string, mixed> */
    public static function fiche(Fiche $fiche, Contact $contact): array
    {
        $attest = $fiche->attest();
        $certifier = $attest->certifier();
        $certifiedFrom = $attest->certifiedFrom();
        $certifiedTo = $attest->certifiedTo();

        return self::withoutEmpty([
            '$s' => SchemaVersion::FICHE_281_86,
            'k' => $fiche->key(),
            '2010' => $fiche->key(),
            '2031' => $attest->certificationCode(),
            '2164' => $certifiedFrom === null ? null : $certifiedFrom->format(self::DATE),
            '2171' => $certifiedTo === null ? null : $certifiedTo->format(self::DATE),
            'b' => $attest->schuldenaar()->key(),
            'childRef' => $attest->child()->key(),
            'd' => $attest->organisator()->key(),
            'certRef' => $certifier === null ? null : $certifier->key(),
            'c' => $contact->key(),
            '4101' => array_map([self::class, 'periode'], $fiche->periodes()),
        ]);
    }

    /** @return array<string, mixed> */
    private static function periode(Periode $periode): array
    {
        $dayRate = $periode->dayRate();

        return self::withoutEmpty([
            '2055' => $periode->from()->format(self::DATE),
            '2056' => $periode->to()->format(self::DATE),
            '2110' => new JsonNumber((string) $periode->days()->roundedUp()),
            '2111' => $dayRate === null ? null : new JsonNumber($dayRate->toDecimalString()),
            '2060' => new JsonNumber($periode->amount()->toDecimalString()),
        ]);
    }

    /**
     * @param string[] $firstNames
     * @param string[] $lastNames
     *
     * @return array<string, mixed>
     */
    private static function person(
        string $key,
        ?string $nationalNumber,
        array $firstNames,
        array $lastNames,
        ?string $birthDate,
        ?Address $address
    ): array {
        return self::withoutEmpty([
            '$s' => SchemaVersion::PERSON,
            'k' => $key,
            'i' => self::withoutEmpty(['ssin' => $nationalNumber]),
            'fn' => $firstNames,
            'ln' => $lastNames,
            'bd' => $birthDate,
            'a' => self::address($address),
        ]);
    }

    /**
     * @param array<string, string> $names
     *
     * @return array<string, mixed>
     */
    private static function organisation(
        string $key,
        ?string $companyNumber,
        array $names,
        ?string $legalForm,
        ?Address $address
    ): array {
        return self::withoutEmpty([
            '$s' => SchemaVersion::ORGANISATION,
            'k' => $key,
            'i' => self::withoutEmpty(['cbein' => $companyNumber]),
            'n' => $names,
            'f' => $legalForm,
            'a' => self::address($address),
        ]);
    }

    /** @return array<string, string>|null */
    private static function address(?Address $address): ?array
    {
        if ($address === null || $address->isEmpty()) {
            return null;
        }
        $country = $address->countryIso2();

        return self::withoutEmpty([
            's' => $address->street(),
            'n' => $address->number(),
            'b' => $address->box(),
            'p' => $address->postcode(),
            'c' => $address->municipality(),
            'l' => NisCountryCode::isKnown($country) ? NisCountryCode::fromIso2($country) : $country,
        ]);
    }

    /**
     * @param array<string, mixed> $record
     *
     * @return array<string, mixed>
     */
    private static function withoutEmpty(array $record): array
    {
        return array_filter($record, static function ($value): bool {
            return $value !== null && $value !== [];
        });
    }
}
