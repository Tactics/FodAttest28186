<?php

namespace Tactics\FodAttest28186\JsonLines;

use InvalidArgumentException;

/**
 * An amount in euros, held in whole cents so that no float is ever involved.
 */
final class Amount
{
    /** @var int */
    private $cents;

    private function __construct(int $cents)
    {
        $this->cents = $cents;
    }

    /**
     * @param string|int $euros a decimal string such as "10.20" or a whole number of euros
     */
    public static function fromEuros($euros): Amount
    {
        $decimal = DecimalInput::parse($euros, 'amount');
        $fraction = rtrim($decimal['fraction'], '0');
        if (strlen($fraction) > 2) {
            throw new InvalidArgumentException(sprintf('Amount "%s" has more than 2 decimals', $euros));
        }
        $cents = (int) $decimal['integer'] * 100 + (int) str_pad($fraction, 2, '0');

        return new self($decimal['negative'] ? -$cents : $cents);
    }

    public static function fromCents(int $cents): Amount
    {
        return new self($cents);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function toDecimalString(): string
    {
        $absolute = abs($this->cents);

        return sprintf('%s%d.%02d', $this->cents < 0 ? '-' : '', intdiv($absolute, 100), $absolute % 100);
    }
}
