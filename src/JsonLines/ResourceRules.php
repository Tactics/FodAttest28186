<?php

namespace Tactics\FodAttest28186\JsonLines;

use Tactics\FodAttest28186\ValueObject\NationalRegistryNumber;

/**
 * @internal Belcotax schema and business rules for the resources (contact, person, organisation).
 */
final class ResourceRules
{
    public const MAXIMUM_KEY_LENGTH = 255;

    private const SSIN_PATTERN = '/^[0-9]{2}(0[0-9]|1[0-2]|2[0-9]|3[0-2]|4[0-9]|5[0-2])([0-2][0-9]|3[01])[0-9]{3}([0-8][0-9]|9[0-7])$/';
    private const COMPANY_NUMBER_PATTERN = '/^[019][0-9]{9}$/';
    private const LEGAL_FORM_PATTERN = '/^[A-Z]{1,15}$/';
    private const EMAIL_PATTERN = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
    private const PHONE_PATTERN = '/^\+[0-9]{9,15}$/';
    private const LANGUAGES = ['nl', 'fr', 'de'];
    private const MAXIMUM_NAMES = 5;
    private const MAXIMUM_NAME_LENGTH = 50;
    private const MAXIMUM_ORGANISATION_NAME_LENGTH = 255;
    private const ADDRESS_FIELD_LENGTHS = [
        'street' => 100,
        'number' => 20,
        'box' => 100,
        'postcode' => 50,
        'municipality' => 100,
    ];

    /** @return Reason[] */
    public static function contact(Contact $contact): array
    {
        $reasons = self::key(InvalidResource::CONTACT, $contact->key());
        if (preg_match(self::EMAIL_PATTERN, $contact->email()) !== 1) {
            $reasons[] = Reason::of(Reason::CONTACT_EMAIL_INVALID);
        }
        if (!in_array($contact->language(), self::LANGUAGES, true)) {
            $reasons[] = Reason::of(Reason::CONTACT_LANGUAGE_INVALID, ['language' => $contact->language()]);
        }
        $reasons = array_merge(
            $reasons,
            self::names(InvalidResource::CONTACT, 'first_names', $contact->firstNames()),
            self::names(InvalidResource::CONTACT, 'last_names', $contact->lastNames())
        );
        foreach (['mobile' => $contact->mobilePhone(), 'landline' => $contact->landlinePhone()] as $field => $phone) {
            if ($phone !== null && preg_match(self::PHONE_PATTERN, $phone) !== 1) {
                $reasons[] = Reason::of(Reason::CONTACT_PHONE_INVALID, ['field' => $field]);
            }
        }

        return $reasons;
    }

    /** @return Reason[] */
    public static function organisator(Organisator $organisator): array
    {
        $role = InvalidResource::ORGANISATOR;
        $reasons = self::key($role, $organisator->key());
        $missing = [];

        if ($organisator->isPerson()) {
            $nationalNumber = $organisator->nationalNumber();
            if ($nationalNumber === null) {
                $missing[] = 'national_number';
            } elseif (!self::isValidNationalNumber($nationalNumber)) {
                $reasons[] = Reason::of(Reason::NATIONAL_NUMBER_INVALID, ['role' => $role]);
            }
            if ($organisator->lastNames() === []) {
                $missing[] = 'last_name';
            }
            $reasons = array_merge(
                $reasons,
                self::names($role, 'first_names', $organisator->firstNames()),
                self::names($role, 'last_names', $organisator->lastNames())
            );
        } else {
            if ($organisator->companyNumber() === null) {
                $missing[] = 'company_number';
            }
            $reasons = array_merge($reasons, self::organisation($role, $organisator->companyNumber(), $organisator->names()));
            $legalForm = $organisator->legalForm();
            if ($legalForm !== null && preg_match(self::LEGAL_FORM_PATTERN, $legalForm) !== 1) {
                $reasons[] = Reason::of(Reason::LEGAL_FORM_INVALID, ['role' => $role]);
            }
        }

        $missing = array_merge($missing, self::missingAddressParts($organisator->address()));
        if ($missing !== []) {
            $reasons[] = Reason::of(Reason::ORGANISATOR_IDENTIFICATION_INCOMPLETE, ['missing' => implode(',', $missing)]);
        }

        return array_merge($reasons, self::address($role, $organisator->address()));
    }

    /** @return Reason[] */
    public static function certifier(Certifier $certifier): array
    {
        $role = InvalidResource::CERTIFIER;

        return array_merge(
            self::key($role, $certifier->key()),
            self::organisation($role, $certifier->companyNumber(), $certifier->names()),
            self::address($role, $certifier->address())
        );
    }

    /**
     * Schema checks shared by the child and the schuldenaar; the identification rules differ and live in AttestRules.
     *
     * @param string[] $firstNames
     * @param string[] $lastNames
     *
     * @return Reason[]
     */
    public static function person(string $role, string $key, ?string $nationalNumber, array $firstNames, array $lastNames, ?Address $address): array
    {
        $reasons = self::key($role, $key);
        if ($nationalNumber !== null && !self::isValidNationalNumber($nationalNumber)) {
            $reasons[] = Reason::of(Reason::NATIONAL_NUMBER_INVALID, ['role' => $role]);
        }

        return array_merge(
            $reasons,
            self::names($role, 'first_names', $firstNames),
            self::names($role, 'last_names', $lastNames),
            self::address($role, $address)
        );
    }

    /**
     * Street, postcode, municipality and country, the address parts Belcotax requires for identification.
     * The house number is not required: FOD's minimum sets list a.s, a.p, a.c and a.l only (FORMAT-SPEC §5.1 B9-B12,
     * from guide v2 §6.1.1 p.24 and p.158), and the person and organisation schemas require only "l" in an address.
     * A given address without a country is reported by the address check (address_country_missing) instead.
     *
     * @return string[]
     */
    public static function missingAddressParts(?Address $address): array
    {
        if ($address === null || $address->isEmpty()) {
            return ['street', 'postcode', 'municipality', 'country'];
        }
        $parts = [
            'street' => $address->street(),
            'postcode' => $address->postcode(),
            'municipality' => $address->municipality(),
        ];

        return array_keys(array_filter($parts, static function (?string $value): bool {
            return $value === null;
        }));
    }

    /** @return Reason[] */
    public static function key(string $role, string $key, int $maximum = self::MAXIMUM_KEY_LENGTH): array
    {
        $length = Text::length($key);
        if ($length === 0) {
            return [Reason::of(Reason::KEY_EMPTY, ['role' => $role])];
        }
        if ($length > $maximum) {
            return [Reason::of(Reason::KEY_TOO_LONG, ['role' => $role, 'length' => $length, 'maximum' => $maximum])];
        }

        return [];
    }

    /**
     * @param array<string, string> $names
     *
     * @return Reason[]
     */
    private static function organisation(string $role, ?string $companyNumber, array $names): array
    {
        $reasons = [];
        if ($companyNumber !== null && preg_match(self::COMPANY_NUMBER_PATTERN, $companyNumber) !== 1) {
            $reasons[] = Reason::of(Reason::COMPANY_NUMBER_INVALID, ['role' => $role]);
        }
        $named = false;
        foreach ($names as $language => $name) {
            if (!in_array($language, self::LANGUAGES, true)) {
                continue;
            }
            $named = true;
            if (Text::length($name) > self::MAXIMUM_ORGANISATION_NAME_LENGTH) {
                $reasons[] = Reason::of(
                    Reason::ORGANISATION_NAME_TOO_LONG,
                    ['role' => $role, 'language' => $language, 'maximum' => self::MAXIMUM_ORGANISATION_NAME_LENGTH]
                );
            }
        }
        if (!$named) {
            $reasons[] = Reason::of(Reason::ORGANISATION_NAME_MISSING, ['role' => $role]);
        }

        return $reasons;
    }

    /**
     * @param string[] $names
     *
     * @return Reason[]
     */
    private static function names(string $role, string $field, array $names): array
    {
        $tooLong = array_filter($names, static function (string $name): bool {
            return Text::length($name) > self::MAXIMUM_NAME_LENGTH;
        });
        if (count($names) <= self::MAXIMUM_NAMES && $tooLong === []) {
            return [];
        }

        return [Reason::of(Reason::NAMES_INVALID, [
            'role' => $role,
            'field' => $field,
            'maximumCount' => self::MAXIMUM_NAMES,
            'maximumLength' => self::MAXIMUM_NAME_LENGTH,
        ])];
    }

    /** @return Reason[] */
    private static function address(string $role, ?Address $address): array
    {
        if ($address === null || $address->isEmpty()) {
            return [];
        }
        $reasons = [];
        $values = [
            'street' => $address->street(),
            'number' => $address->number(),
            'box' => $address->box(),
            'postcode' => $address->postcode(),
            'municipality' => $address->municipality(),
        ];
        foreach (self::ADDRESS_FIELD_LENGTHS as $field => $maximum) {
            if ($values[$field] !== null && Text::length($values[$field]) > $maximum) {
                $reasons[] = Reason::of(Reason::ADDRESS_FIELD_TOO_LONG, ['role' => $role, 'field' => $field, 'maximum' => $maximum]);
            }
        }
        $country = $address->countryIso2();
        if ($country === '') {
            $reasons[] = Reason::of(Reason::ADDRESS_COUNTRY_MISSING, ['role' => $role]);
        } elseif (!NisCountryCode::isKnown($country)) {
            $reasons[] = Reason::of(Reason::ADDRESS_COUNTRY_UNKNOWN, ['role' => $role, 'country' => $country]);
        }

        return $reasons;
    }

    private static function isValidNationalNumber(string $nationalNumber): bool
    {
        return preg_match(self::SSIN_PATTERN, $nationalNumber) === 1 && NationalRegistryNumber::hasValidChecksum($nationalNumber);
    }
}
