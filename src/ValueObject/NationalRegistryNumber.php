<?php

namespace Tactics\FodAttest28186\ValueObject;

use Assert\Assertion;
use Assert\AssertionFailedException;
use DateTimeImmutable;

/**
 * Belgian national registry number (rijksregisternummer), bis number or self-assigned number.
 * Validation follows the rules of setbased/rijksregisternummer (MIT), inlined to stay PHP 7.3 compatible.
 */
final class NationalRegistryNumber
{
    /** @var string */
    private $nationalRegistryNumber;

    /**
     * @param string $nationalRegistryNumber
     * @throws AssertionFailedException
     */
    private function __construct(string $nationalRegistryNumber)
    {
        $clean = preg_replace('/[\.\-\ ]/', '', $nationalRegistryNumber);
        Assertion::true(self::isValid($clean), 'Invalid argument passed for NationalRegistryNumber');
        $this->nationalRegistryNumber = $clean;
    }

    /**
     * @throws AssertionFailedException
     */
    public static function fromString(string $nationalRegistryNumber): NationalRegistryNumber
    {
        return new self($nationalRegistryNumber);
    }

    /**
     * @throws AssertionFailedException when the number does not encode a birthday (bis number with unknown birthday)
     */
    public function dayOfBirth(): DayOfBirth
    {
        list($year, $month, $day) = self::birthdayParts($this->nationalRegistryNumber);
        Assertion::notEq($month, 0, 'NationalRegistryNumber does not contain a day of birth');

        return DayOfBirth::fromDateTime(
            DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day))
        );
    }

    /**
     * @return string
     */
    public function value(): string
    {
        return $this->nationalRegistryNumber;
    }

    /**
     * Only the modulo 97 check (born before or from 2000), without the birthday and counter checks of fromString().
     * Belcotax checks no more than this; its own test numbers use counter 999.
     */
    public static function hasValidChecksum(string $number): bool
    {
        return preg_match('/^\d{11}$/', $number) === 1 && self::bornBefore2000($number) !== null;
    }

    private static function isValid(string $number): bool
    {
        if (preg_match('/^\d{11}$/', $number) !== 1) {
            return false;
        }

        if (self::bornBefore2000($number) === null) {
            return false;
        }

        if (self::monthOffset((int) substr($number, 2, 2)) === null) {
            return false;
        }

        list($year, $month, $day) = self::birthdayParts($number);
        if ($month !== 0 && !checkdate($month, $day, $year)) {
            return false;
        }

        $counter = (int) substr($number, 6, 3);

        return $counter >= 1 && $counter <= 998;
    }

    private static function bornBefore2000(string $number): ?bool
    {
        $base = (int) substr($number, 0, 9);
        $checkDigits = (int) substr($number, 9, 2);

        if (97 - ($base % 97) === $checkDigits) {
            return true;
        }

        if (97 - ((2000000000 + $base) % 97) === $checkDigits) {
            return false;
        }

        return null;
    }

    /**
     * Bis numbers add 20 (unknown gender) or 40 (known gender) to the month, self-assigned numbers add 60.
     */
    private static function monthOffset(int $encodedMonth): ?int
    {
        foreach ([0, 20, 40, 60] as $offset) {
            if ($encodedMonth >= $offset && $encodedMonth <= $offset + 12) {
                return $offset;
            }
        }

        return null;
    }

    /**
     * @return int[] year, month (0 when unknown), day
     */
    private static function birthdayParts(string $number): array
    {
        $century = self::bornBefore2000($number) ? '19' : '20';
        $encodedMonth = (int) substr($number, 2, 2);

        return [
            (int) ($century . substr($number, 0, 2)),
            $encodedMonth - (int) self::monthOffset($encodedMonth),
            (int) substr($number, 4, 2),
        ];
    }
}
