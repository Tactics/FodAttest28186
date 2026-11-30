<?php

namespace Tactics\FodAttest28186\JsonLines;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * The child in care (written as "childRef").
 */
final class Child
{
    /** @var string */
    private $key;

    /** @var string|null */
    private $nationalNumber;

    /** @var string[] */
    private $lastNames;

    /** @var string[] */
    private $firstNames;

    /** @var DateTimeImmutable|null */
    private $birthDate;

    /** @var Address|null */
    private $address;

    /**
     * Schema-level checks (key length at most 255, identification numbers, names, address) are done by the validation step, not here.
     *
     * @param string|null $nationalNumber national number, separators are removed
     * @param string|string[]|null $lastNames
     * @param string|string[]|null $firstNames
     */
    public function __construct(
        string $key,
        ?string $nationalNumber,
        $lastNames,
        $firstNames,
        ?DateTimeInterface $birthDate,
        ?Address $address
    ) {
        $this->key = $key;
        $this->nationalNumber = Text::digitsOrNull($nationalNumber);
        $this->lastNames = Text::names($lastNames);
        $this->firstNames = Text::names($firstNames);
        $this->birthDate = $birthDate === null ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate->format('Y-m-d'));
        $this->address = $address;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function nationalNumber(): ?string
    {
        return $this->nationalNumber;
    }

    /** @return string[] */
    public function lastNames(): array
    {
        return $this->lastNames;
    }

    /** @return string[] */
    public function firstNames(): array
    {
        return $this->firstNames;
    }

    public function birthDate(): ?DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function address(): ?Address
    {
        return $this->address;
    }
}
