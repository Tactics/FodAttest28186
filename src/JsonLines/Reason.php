<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * Why a fiscaal attest or resource is not written, or why Belcotax will warn about it.
 *
 * Translate on code() with parameters(); message() is the English text with the parameters filled in.
 * Neither the message nor the parameters ever contain a national number or other personal data.
 *
 * Parameters that name things are machine tokens, so a consuming application can translate each one:
 * - role: child, schuldenaar, organisator, certifier, contact, fiche
 * - roles: comma-separated roles, e.g. "child,schuldenaar" (national_numbers_not_distinct)
 * - missing: comma-separated, in this order: national_number, company_number, last_name, first_name, birth_date,
 *   street, postcode, municipality, country, e.g. "last_name,street,postcode"
 * - field: first_names, last_names (names_invalid); street, number, box, postcode, municipality
 *   (address_field_too_long); mobile, landline (contact_phone_invalid)
 * - language: nl, fr, de (organisation_name_too_long); the given value for contact_language_invalid
 * Other parameters are values: dates (Y-m-d), decimal amounts, counts, keys, the given country or certification code.
 * message() renders tokens as English words: "last_name,street" becomes "last name, street", roles are joined with "and".
 */
final class Reason
{
    public const KEY_EMPTY = 'key_empty';
    public const KEY_TOO_LONG = 'key_too_long';
    public const PERIODE_DATES_REVERSED = 'periode_dates_reversed';
    public const PERIODE_DAYS_BELOW_ONE = 'periode_days_below_one';
    public const PERIODE_DAYS_EXCEED_PERIODE = 'periode_days_exceed_periode';
    public const PERIODE_AMOUNT_NOT_POSITIVE = 'periode_amount_not_positive';
    public const PERIODE_DAY_RATE_BELOW_MINIMUM = 'periode_day_rate_below_minimum';
    public const PERIODE_AMOUNT_ABOVE_DAY_RATE = 'periode_amount_above_day_rate';
    public const NATIONAL_NUMBERS_NOT_DISTINCT = 'national_numbers_not_distinct';
    public const NATIONAL_NUMBER_INVALID = 'national_number_invalid';
    public const CHILD_IDENTIFICATION_INCOMPLETE = 'child_identification_incomplete';
    public const SCHULDENAAR_IDENTIFICATION_INCOMPLETE = 'schuldenaar_identification_incomplete';
    public const ORGANISATOR_IDENTIFICATION_INCOMPLETE = 'organisator_identification_incomplete';
    public const COMPANY_NUMBER_INVALID = 'company_number_invalid';
    public const ORGANISATION_NAME_MISSING = 'organisation_name_missing';
    public const ORGANISATION_NAME_TOO_LONG = 'organisation_name_too_long';
    public const LEGAL_FORM_INVALID = 'legal_form_invalid';
    public const NAMES_INVALID = 'names_invalid';
    public const ADDRESS_FIELD_TOO_LONG = 'address_field_too_long';
    public const ADDRESS_COUNTRY_MISSING = 'address_country_missing';
    public const ADDRESS_COUNTRY_UNKNOWN = 'address_country_unknown';
    public const CERTIFICATION_CODE_INVALID = 'certification_code_invalid';
    public const CERTIFICATION_DATES_REVERSED = 'certification_dates_reversed';
    public const CONTACT_EMAIL_INVALID = 'contact_email_invalid';
    public const CONTACT_LANGUAGE_INVALID = 'contact_language_invalid';
    public const CONTACT_PHONE_INVALID = 'contact_phone_invalid';
    public const CONTACT_INVALID = 'contact_invalid';
    public const ORGANISATOR_INVALID = 'organisator_invalid';
    public const CERTIFIER_INVALID = 'certifier_invalid';

    public const DAY_RATE_MISSING = 'day_rate_missing';
    public const CHILD_NATIONAL_NUMBER_MISSING = 'child_national_number_missing';
    public const SCHULDENAAR_NATIONAL_NUMBER_MISSING = 'schuldenaar_national_number_missing';

    private const MESSAGES = [
        self::KEY_EMPTY => 'The {role} key is empty',
        self::KEY_TOO_LONG => 'The {role} key has {length} characters, at most {maximum} are allowed',
        self::PERIODE_DATES_REVERSED => 'Periode {from} to {to}: the start date is after the end date',
        self::PERIODE_DAYS_BELOW_ONE => 'Periode {from} to {to}: the number of days ({days}) must be at least 1',
        self::PERIODE_DAYS_EXCEED_PERIODE => 'Periode {from} to {to}: {days} days is more than the {calendarDays} calendar days of the periode',
        self::PERIODE_AMOUNT_NOT_POSITIVE => 'Periode {from} to {to}: the amount ({amount}) must be more than 0',
        self::PERIODE_DAY_RATE_BELOW_MINIMUM => 'Periode {from} to {to}: the day rate ({dayRate}) must be at least 0.01',
        self::PERIODE_AMOUNT_ABOVE_DAY_RATE => 'Periode {from} to {to}: the amount ({amount}) is more than (day rate + 0.01) x days ({maximum})',
        self::NATIONAL_NUMBERS_NOT_DISTINCT => 'The {roles} have the same national number',
        self::NATIONAL_NUMBER_INVALID => 'The national number of the {role} is not a valid national or BIS number',
        self::CHILD_IDENTIFICATION_INCOMPLETE => 'The child has no national number and is missing: {missing}',
        self::SCHULDENAAR_IDENTIFICATION_INCOMPLETE => 'The schuldenaar has no national number and is missing: {missing}',
        self::ORGANISATOR_IDENTIFICATION_INCOMPLETE => 'The organisator is missing: {missing}',
        self::COMPANY_NUMBER_INVALID => 'The company number (KBO) of the {role} is not 10 digits starting with 0, 1 or 9',
        self::ORGANISATION_NAME_MISSING => 'The {role} has no name',
        self::ORGANISATION_NAME_TOO_LONG => 'The {language} name of the {role} has more than {maximum} characters',
        self::LEGAL_FORM_INVALID => 'The legal form of the {role} must be 1 to 15 capital letters',
        self::NAMES_INVALID => 'The {field} of the {role} must be at most {maximumCount} names of at most {maximumLength} characters each',
        self::ADDRESS_FIELD_TOO_LONG => 'The {field} in the address of the {role} has more than {maximum} characters',
        self::ADDRESS_COUNTRY_MISSING => 'The address of the {role} has no country',
        self::ADDRESS_COUNTRY_UNKNOWN => 'The address of the {role} has an unknown country code "{country}"',
        self::CERTIFICATION_CODE_INVALID => 'The certification code "{code}" is not one of 0, 1, 2, 3 or 4',
        self::CERTIFICATION_DATES_REVERSED => 'The certification start date {from} is after its end date {to}',
        self::CONTACT_EMAIL_INVALID => 'The e-mail address of the contact is not valid',
        self::CONTACT_LANGUAGE_INVALID => 'The language "{language}" of the contact is not nl, fr or de',
        self::CONTACT_PHONE_INVALID => 'The {field} phone number of the contact is not in international format (+ and 9 to 15 digits)',
        self::CONTACT_INVALID => 'The contact "{key}" is invalid',
        self::ORGANISATOR_INVALID => 'The organisator "{key}" is invalid',
        self::CERTIFIER_INVALID => 'The certifier "{key}" is invalid',
        self::DAY_RATE_MISSING => 'Periode {from} to {to}: the amount ({amount}) is more than {threshold} per day but no day rate is given',
        self::CHILD_NATIONAL_NUMBER_MISSING => 'The child has no national number',
        self::SCHULDENAAR_NATIONAL_NUMBER_MISSING => 'The schuldenaar has no national number',
    ];

    private const TOKEN_LIST_SEPARATORS = ['missing' => ', ', 'roles' => ' and ', 'field' => ', '];

    /** @var string */
    private $code;

    /** @var array<string, string> */
    private $parameters;

    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(string $code, array $parameters)
    {
        $this->code = $code;
        $this->parameters = array_map('strval', $parameters);
    }

    /**
     * @param array<string, string|int> $parameters
     *
     * @internal
     */
    public static function of(string $code, array $parameters = []): Reason
    {
        return new self($code, $parameters);
    }

    public function code(): string
    {
        return $this->code;
    }

    /**
     * Values for the placeholders of the message, e.g. ["role" => "child"].
     *
     * @return array<string, string>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /**
     * The English message template, with placeholders such as "{role}".
     */
    public function template(): string
    {
        return self::MESSAGES[$this->code];
    }

    public function message(): string
    {
        $replacements = [];
        foreach ($this->parameters as $name => $value) {
            $replacements['{' . $name . '}'] = isset(self::TOKEN_LIST_SEPARATORS[$name])
                ? str_replace('_', ' ', implode(self::TOKEN_LIST_SEPARATORS[$name], explode(',', $value)))
                : $value;
        }

        return strtr($this->template(), $replacements);
    }
}
