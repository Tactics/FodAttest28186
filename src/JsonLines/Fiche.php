<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * One Belcotax record of a fiscaal attest: at most 4 periodes, identified by its fichesleutel.
 */
final class Fiche
{
    public const MAX_PERIODES = 4;

    public const MAXIMUM_KEY_LENGTH = 100;

    /** @var string */
    private $key;

    /** @var int */
    private $number;

    /** @var FiscaalAttest */
    private $attest;

    /** @var Periode[] */
    private $periodes;

    /**
     * @param Periode[] $periodes
     */
    public function __construct(FiscaalAttest $attest, int $number, array $periodes)
    {
        $this->attest = $attest;
        $this->number = $number;
        $this->key = $attest->keyBase() . '-' . $number;
        $this->periodes = array_values($periodes);
    }

    /**
     * The fichesleutel, also written as attest number (field 2010).
     */
    public function key(): string
    {
        return $this->key;
    }

    public function number(): int
    {
        return $this->number;
    }

    public function attest(): FiscaalAttest
    {
        return $this->attest;
    }

    /** @return Periode[] */
    public function periodes(): array
    {
        return $this->periodes;
    }
}
