<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The exact number of days of a periode, half days included. Belcotax only accepts whole days.
 */
final class Days
{
    /** @var string */
    private $exact;

    /** @var int */
    private $roundedUp;

    private function __construct(string $exact, int $roundedUp)
    {
        $this->exact = $exact;
        $this->roundedUp = $roundedUp;
    }

    /**
     * @param string|int $days a decimal string such as "4.5" or a whole number
     */
    public static function fromInput($days): Days
    {
        $decimal = DecimalInput::parse($days, 'number of days');
        $integer = (int) $decimal['integer'];
        $hasFraction = trim($decimal['fraction'], '0') !== '';
        $fraction = rtrim($decimal['fraction'], '0');
        $exact = ($decimal['negative'] ? '-' : '') . $decimal['integer'] . ($fraction === '' ? '' : '.' . $fraction);

        if ($decimal['negative']) {
            return new self($exact, -$integer);
        }

        return new self($exact, $hasFraction ? $integer + 1 : $integer);
    }

    public function exact(): string
    {
        return $this->exact;
    }

    public function roundedUp(): int
    {
        return $this->roundedUp;
    }
}
