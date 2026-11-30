<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The organiser of the childcare (written as "d", the debtor in Belcotax terms): an organisation, or a person.
 */
final class Organisator
{
    /** @var string */
    private $key;

    /** @var bool */
    private $isPerson;

    /** @var string|null */
    private $companyNumber;

    /** @var array<string, string> */
    private $names;

    /** @var string|null */
    private $legalForm;

    /** @var string|null */
    private $nationalNumber;

    /** @var string[] */
    private $lastNames;

    /** @var string[] */
    private $firstNames;

    /** @var Address|null */
    private $address;

    private function __construct(string $key, bool $isPerson, ?Address $address)
    {
        $this->key = $key;
        $this->isPerson = $isPerson;
        $this->address = $address;
        $this->names = [];
        $this->lastNames = [];
        $this->firstNames = [];
    }

    /**
     * Schema-level checks (key length at most 255, identification numbers, names, address) are done by the validation step, not here.
     *
     * @param string $companyNumber KBO number, separators are removed
     * @param string|array<string, string> $name a Dutch name, or names per language (nl, fr, de)
     */
    public static function organisation(string $key, string $companyNumber, $name, ?Address $address): Organisator
    {
        $organisator = new self($key, false, $address);
        $organisator->companyNumber = Text::digitsOrNull($companyNumber);
        $organisator->names = OrganisationName::perLanguage($name);

        return $organisator;
    }

    /**
     * Schema-level checks (key length at most 255, identification numbers, names, address) are done by the validation step, not here.
     *
     * @param string $nationalNumber national or BIS number, separators are removed
     * @param string|string[]|null $lastNames
     * @param string|string[]|null $firstNames
     */
    public static function person(string $key, string $nationalNumber, $lastNames, $firstNames, ?Address $address): Organisator
    {
        $organisator = new self($key, true, $address);
        $organisator->nationalNumber = Text::digitsOrNull($nationalNumber);
        $organisator->lastNames = Text::names($lastNames);
        $organisator->firstNames = Text::names($firstNames);

        return $organisator;
    }

    /**
     * @param string $legalForm English abbreviation as Belcotax expects it, e.g. "PLC" or "OTHER"
     */
    public function withLegalForm(string $legalForm): Organisator
    {
        $clone = clone $this;
        $clone->legalForm = Text::orNull($legalForm);

        return $clone;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function isPerson(): bool
    {
        return $this->isPerson;
    }

    public function companyNumber(): ?string
    {
        return $this->companyNumber;
    }

    /** @return array<string, string> */
    public function names(): array
    {
        return $this->names;
    }

    public function legalForm(): ?string
    {
        return $this->legalForm;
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

    public function address(): ?Address
    {
        return $this->address;
    }
}
