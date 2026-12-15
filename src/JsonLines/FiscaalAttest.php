<?php

namespace Tactics\FodAttest28186\JsonLines;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * The yearly childcare attest per child, schuldenaar and organisator. It becomes one fiche per 4 periodes.
 */
final class FiscaalAttest
{
    /** @var string */
    private $keyBase;

    /** @var Organisator */
    private $organisator;

    /** @var Schuldenaar */
    private $schuldenaar;

    /** @var Child */
    private $child;

    /** @var Periode[] */
    private $periodes;

    /** @var string|null */
    private $certificationCode;

    /** @var Certifier|null */
    private $certifier;

    /** @var DateTimeImmutable|null */
    private $certifiedFrom;

    /** @var DateTimeImmutable|null */
    private $certifiedTo;

    /**
     * Fiche key length (at most 100 characters, field 2010) is checked by the validation step, not here.
     *
     * @param string $keyBase the fichesleutels are "{keyBase}-1", "{keyBase}-2", ...
     * @param Periode[] $periodes at least one
     *
     * @throws InvalidArgumentException when there are no periodes
     */
    public function __construct(
        string $keyBase,
        Organisator $organisator,
        Schuldenaar $schuldenaar,
        Child $child,
        array $periodes
    ) {
        if ($periodes === []) {
            throw new InvalidArgumentException(sprintf('Fiscaal attest "%s" has no periodes', $keyBase));
        }
        $this->keyBase = $keyBase;
        $this->organisator = $organisator;
        $this->schuldenaar = $schuldenaar;
        $this->child = $child;
        $this->periodes = array_values($periodes);
    }

    /**
     * Section I. Only needed when the organisator is not itself the certifying authority.
     *
     * @param string $certificationCode field 2031: "1" to "4" (or "0", not applicable)
     */
    public function withCertification(
        string $certificationCode,
        ?Certifier $certifier,
        ?DateTimeInterface $certifiedFrom = null,
        ?DateTimeInterface $certifiedTo = null
    ): FiscaalAttest {
        $clone = clone $this;
        $clone->certificationCode = $certificationCode;
        $clone->certifier = $certifier;
        $clone->certifiedFrom = self::dayOrNull($certifiedFrom);
        $clone->certifiedTo = self::dayOrNull($certifiedTo);

        return $clone;
    }

    /**
     * The periodes sorted by start date and split into fiches of at most 4.
     * Ties are broken on end date, days, day rate and amount, so the result does not depend on the caller's order.
     *
     * @return Fiche[]
     */
    public function fiches(): array
    {
        $fiches = [];
        foreach (array_chunk($this->periodesByStartDate(), Fiche::MAX_PERIODES) as $index => $chunk) {
            $fiches[] = new Fiche($this, $index + 1, $chunk);
        }

        return $fiches;
    }

    public function keyBase(): string
    {
        return $this->keyBase;
    }

    public function organisator(): Organisator
    {
        return $this->organisator;
    }

    public function schuldenaar(): Schuldenaar
    {
        return $this->schuldenaar;
    }

    public function child(): Child
    {
        return $this->child;
    }

    /** @return Periode[] */
    public function periodes(): array
    {
        return $this->periodes;
    }

    public function certificationCode(): ?string
    {
        return $this->certificationCode;
    }

    public function certifier(): ?Certifier
    {
        return $this->certifier;
    }

    public function certifiedFrom(): ?DateTimeImmutable
    {
        return $this->certifiedFrom;
    }

    public function certifiedTo(): ?DateTimeImmutable
    {
        return $this->certifiedTo;
    }

    /** @return Periode[] */
    private function periodesByStartDate(): array
    {
        $indexed = [];
        foreach ($this->periodes as $position => $periode) {
            $indexed[] = [self::sortKey($periode, $position), $periode];
        }
        usort($indexed, static function (array $a, array $b): int {
            return $a[0] <=> $b[0];
        });

        return array_column($indexed, 1);
    }

    /**
     * @return array<int, string|int|float>
     */
    private static function sortKey(Periode $periode, int $position): array
    {
        $dayRate = $periode->dayRate();

        return [
            $periode->from()->format('Y-m-d'),
            $periode->to()->format('Y-m-d'),
            (float) $periode->days()->exact(),
            $periode->days()->exact(),
            $dayRate === null ? PHP_INT_MIN : $dayRate->cents(),
            $periode->amount()->cents(),
            $position,
        ];
    }

    private static function dayOrNull(?DateTimeInterface $date): ?DateTimeImmutable
    {
        if ($date === null) {
            return null;
        }
        /** @var DateTimeImmutable $day */
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date->format('Y-m-d'));

        return $day;
    }
}
