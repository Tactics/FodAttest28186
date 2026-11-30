<?php

namespace Tactics\FodAttest28186\ValueObject;

use Assert\Assertion;
use Assert\AssertionFailedException;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;

final class DayOfBirth
{
    /** @var DateTimeImmutable */
    private $dayOfBirth;

    /**
     * @throws AssertionFailedException
     */
    private function __construct(DateTimeImmutable $dayOfBirth)
    {
        $now = new DateTimeImmutable('now', $dayOfBirth->getTimezone());
        Assertion::false($dayOfBirth > $now, 'A date of birth can not be in the future');
        $this->dayOfBirth = $dayOfBirth;
    }

    /**
     * @throws AssertionFailedException
     */
    public static function fromDateTime(DateTimeInterface $dayOfBirth): DayOfBirth
    {
        return new self(self::toImmutable($dayOfBirth));
    }

    public function whenAge(int $age): DayOfBirth
    {
        $new = clone ($this);
        $new->dayOfBirth = $this->dayOfBirth->modify(sprintf('+%d years', $age));
        return $new;
    }

    public function isBefore(DateTimeInterface $dateTime): bool
    {
        return self::startOfDay($this->dayOfBirth) < self::startOfDay($dateTime);
    }

    public function isSameDay(DateTimeInterface $dateTime): bool
    {
        return $this->dayOfBirth->format('Y-m-d') === $dateTime->format('Y-m-d');
    }

    public function isBeforeOrEqual(DateTimeInterface $dateTime): bool
    {
        return $this->isBefore($dateTime) || $this->isSameDay($dateTime);
    }

    public function format(): string
    {
        return $this->dayOfBirth->format('d-m-Y');
    }

    public function toPhpDateTime(): DateTime
    {
        return DateTime::createFromImmutable($this->dayOfBirth);
    }

    private static function toImmutable(DateTimeInterface $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime->format('Y-m-d H:i:s.u'), $dateTime->getTimezone());
    }

    private static function startOfDay(DateTimeInterface $dateTime): DateTimeImmutable
    {
        return self::toImmutable($dateTime)->setTime(0, 0);
    }
}
