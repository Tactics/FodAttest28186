<?php

namespace Tactics\FodAttest28186\JsonLines;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * One stretch of care with the same day rate.
 *
 * The constructor only normalises and parses (dates to days, decimals without floats, a day rate of 0 to no day rate).
 * Schema-level value checks (days at least 1, amount above 0, day rate at least 0.01) are done by the validation step, not here.
 */
final class Periode
{
    /** @var DateTimeImmutable */
    private $from;

    /** @var DateTimeImmutable */
    private $to;

    /** @var Days */
    private $days;

    /** @var Amount|null */
    private $dayRate;

    /** @var Amount */
    private $amount;

    /**
     * @param string|int $days exact number of days, half days allowed (e.g. "4.5")
     * @param string|int|null $dayRate euros as a decimal string (e.g. "17.30"), never a float; 0 means no day rate
     * @param string|int $amount euros actually paid, as a decimal string (e.g. "10.20"), never a float
     */
    public function __construct(DateTimeInterface $from, DateTimeInterface $to, $days, $dayRate, $amount)
    {
        $this->from = self::day($from);
        $this->to = self::day($to);
        $this->days = Days::fromInput($days);
        $this->dayRate = self::dayRateOrNull($dayRate);
        $this->amount = Amount::fromEuros($amount);
    }

    public function from(): DateTimeImmutable
    {
        return $this->from;
    }

    public function to(): DateTimeImmutable
    {
        return $this->to;
    }

    public function days(): Days
    {
        return $this->days;
    }

    public function dayRate(): ?Amount
    {
        return $this->dayRate;
    }

    public function amount(): Amount
    {
        return $this->amount;
    }

    /**
     * @param string|int|null $dayRate
     */
    private static function dayRateOrNull($dayRate): ?Amount
    {
        if ($dayRate === null) {
            return null;
        }
        $amount = Amount::fromEuros($dayRate);

        return $amount->cents() === 0 ? null : $amount;
    }

    private static function day(DateTimeInterface $date): DateTimeImmutable
    {
        /** @var DateTimeImmutable $day */
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date->format('Y-m-d'));

        return $day;
    }
}
