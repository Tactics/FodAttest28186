<?php

namespace Tactics\FodAttest28186\JsonLines;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * @internal Belcotax blocking rules and warnings for a fiscaal attest, its child, schuldenaar and periodes.
 * The shared resources (contact, organisator, certifier) are checked once by ResourceRules.
 */
final class AttestRules
{
    private const ROLE_CHILD = 'child';
    private const ROLE_SCHULDENAAR = 'schuldenaar';
    private const ROLE_ORGANISATOR = 'organisator';
    private const ROLE_FICHE = 'fiche';
    private const DATE = 'Y-m-d';
    private const CERTIFICATION_CODES = ['0', '1', '2', '3', '4'];
    private const DAY_RATE_WARNING_THRESHOLD_CENTS = 1730;
    private const MINIMUM_DAY_RATE_CENTS = 1;
    private const SECONDS_PER_DAY = 86400;

    /** @return Reason[] */
    public static function blocking(FiscaalAttest $attest): array
    {
        $reasons = [];
        foreach ($attest->fiches() as $fiche) {
            $reasons = array_merge($reasons, ResourceRules::key(self::ROLE_FICHE, $fiche->key(), Fiche::MAXIMUM_KEY_LENGTH));
        }
        foreach ($attest->periodes() as $periode) {
            $reasons = array_merge($reasons, self::periode($periode));
        }

        return array_merge(
            $reasons,
            self::certification($attest),
            self::child($attest->child()),
            self::schuldenaar($attest->schuldenaar()),
            self::distinctNationalNumbers($attest)
        );
    }

    /** @return Reason[] */
    public static function warnings(FiscaalAttest $attest): array
    {
        $warnings = [];
        foreach ($attest->periodes() as $periode) {
            $days = $periode->days()->roundedUp();
            if ($periode->dayRate() === null && $days >= 1 && $periode->amount()->cents() > self::DAY_RATE_WARNING_THRESHOLD_CENTS * $days) {
                $warnings[] = Reason::of(Reason::DAY_RATE_MISSING, self::periodeParameters($periode) + [
                    'amount' => $periode->amount()->toDecimalString(),
                    'threshold' => Amount::fromCents(self::DAY_RATE_WARNING_THRESHOLD_CENTS)->toDecimalString(),
                ]);
            }
        }
        if ($attest->child()->nationalNumber() === null) {
            $warnings[] = Reason::of(Reason::CHILD_NATIONAL_NUMBER_MISSING);
        }
        if ($attest->schuldenaar()->nationalNumber() === null) {
            $warnings[] = Reason::of(Reason::SCHULDENAAR_NATIONAL_NUMBER_MISSING);
        }

        return $warnings;
    }

    /** @return Reason[] */
    private static function periode(Periode $periode): array
    {
        $reasons = [];
        $parameters = self::periodeParameters($periode);
        $days = $periode->days()->roundedUp();
        $amount = $periode->amount();
        $dayRate = $periode->dayRate();

        if ($periode->from() > $periode->to()) {
            $reasons[] = Reason::of(Reason::PERIODE_DATES_REVERSED, $parameters);
        }
        if ($days < 1) {
            $reasons[] = Reason::of(Reason::PERIODE_DAYS_BELOW_ONE, $parameters + ['days' => $periode->days()->exact()]);
        } elseif ($periode->from() <= $periode->to()) {
            $calendarDays = self::dayNumber($periode->to()) - self::dayNumber($periode->from()) + 1;
            if ($days > $calendarDays) {
                $reasons[] = Reason::of(Reason::PERIODE_DAYS_EXCEED_PERIODE, $parameters + ['days' => $days, 'calendarDays' => $calendarDays]);
            }
        }
        if ($amount->cents() <= 0) {
            $reasons[] = Reason::of(Reason::PERIODE_AMOUNT_NOT_POSITIVE, $parameters + ['amount' => $amount->toDecimalString()]);
        }
        if ($dayRate !== null && $dayRate->cents() < self::MINIMUM_DAY_RATE_CENTS) {
            $reasons[] = Reason::of(Reason::PERIODE_DAY_RATE_BELOW_MINIMUM, $parameters + ['dayRate' => $dayRate->toDecimalString()]);
        } elseif ($dayRate !== null && $days >= 1) {
            $maximum = Amount::fromCents(($dayRate->cents() + 1) * $days);
            if ($amount->cents() > $maximum->cents()) {
                $reasons[] = Reason::of(Reason::PERIODE_AMOUNT_ABOVE_DAY_RATE, $parameters + [
                    'amount' => $amount->toDecimalString(),
                    'maximum' => $maximum->toDecimalString(),
                ]);
            }
        }

        return $reasons;
    }

    /** @return Reason[] */
    private static function certification(FiscaalAttest $attest): array
    {
        $reasons = [];
        $code = $attest->certificationCode();
        if ($code !== null && !in_array($code, self::CERTIFICATION_CODES, true)) {
            $reasons[] = Reason::of(Reason::CERTIFICATION_CODE_INVALID, ['code' => $code]);
        }
        $from = $attest->certifiedFrom();
        $to = $attest->certifiedTo();
        if ($from !== null && $to !== null && $from > $to) {
            $reasons[] = Reason::of(Reason::CERTIFICATION_DATES_REVERSED, ['from' => $from->format(self::DATE), 'to' => $to->format(self::DATE)]);
        }

        return $reasons;
    }

    /** @return Reason[] */
    private static function child(Child $child): array
    {
        $reasons = ResourceRules::person(
            self::ROLE_CHILD,
            $child->key(),
            $child->nationalNumber(),
            $child->firstNames(),
            $child->lastNames(),
            $child->address()
        );
        if ($child->nationalNumber() !== null) {
            return $reasons;
        }
        $missing = array_keys(array_filter([
            'last_name' => $child->lastNames() === [],
            'first_name' => $child->firstNames() === [],
            'birth_date' => $child->birthDate() === null,
        ]));
        $missing = array_merge($missing, ResourceRules::missingAddressParts($child->address()));
        if ($missing !== []) {
            $reasons[] = Reason::of(Reason::CHILD_IDENTIFICATION_INCOMPLETE, ['missing' => implode(',', $missing)]);
        }

        return $reasons;
    }

    /** @return Reason[] */
    private static function schuldenaar(Schuldenaar $schuldenaar): array
    {
        $reasons = ResourceRules::person(
            self::ROLE_SCHULDENAAR,
            $schuldenaar->key(),
            $schuldenaar->nationalNumber(),
            $schuldenaar->firstNames(),
            $schuldenaar->lastNames(),
            $schuldenaar->address()
        );
        if ($schuldenaar->nationalNumber() !== null) {
            return $reasons;
        }
        $missing = $schuldenaar->lastNames() === [] ? ['last_name'] : [];
        $missing = array_merge($missing, ResourceRules::missingAddressParts($schuldenaar->address()));
        if ($missing !== []) {
            $reasons[] = Reason::of(Reason::SCHULDENAAR_IDENTIFICATION_INCOMPLETE, ['missing' => implode(',', $missing)]);
        }

        return $reasons;
    }

    /** @return Reason[] */
    private static function distinctNationalNumbers(FiscaalAttest $attest): array
    {
        $organisator = $attest->organisator();
        $numbers = array_filter([
            self::ROLE_CHILD => $attest->child()->nationalNumber(),
            self::ROLE_SCHULDENAAR => $attest->schuldenaar()->nationalNumber(),
            self::ROLE_ORGANISATOR => $organisator->isPerson() ? $organisator->nationalNumber() : null,
        ]);
        $rolesPerNumber = [];
        foreach ($numbers as $role => $number) {
            $rolesPerNumber[$number][] = $role;
        }
        $reasons = [];
        foreach ($rolesPerNumber as $roles) {
            if (count($roles) > 1) {
                $reasons[] = Reason::of(Reason::NATIONAL_NUMBERS_NOT_DISTINCT, ['roles' => implode(',', $roles)]);
            }
        }

        return $reasons;
    }

    private static function dayNumber(DateTimeInterface $date): int
    {
        $utcMidnight = DateTimeImmutable::createFromFormat('!Y-m-d', $date->format(self::DATE), new DateTimeZone('UTC'));

        return intdiv($utcMidnight->getTimestamp(), self::SECONDS_PER_DAY);
    }

    /** @return array<string, string> */
    private static function periodeParameters(Periode $periode): array
    {
        return ['from' => $periode->from()->format(self::DATE), 'to' => $periode->to()->format(self::DATE)];
    }
}
