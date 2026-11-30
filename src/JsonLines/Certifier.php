<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The certifying authority of Section I (written as "certRef"), e.g. Opgroeien or ONE.
 */
final class Certifier
{
    /** @var string */
    private $key;

    /** @var string|null */
    private $companyNumber;

    /** @var array<string, string> */
    private $names;

    /** @var Address|null */
    private $address;

    /**
     * Schema-level checks (key length at most 255, identification numbers, names, address) are done by the validation step, not here.
     *
     * @param string|null $companyNumber KBO number, separators are removed
     * @param string|array<string, string> $name a Dutch name, or names per language (nl, fr, de)
     */
    public function __construct(string $key, ?string $companyNumber, $name, ?Address $address)
    {
        $this->key = $key;
        $this->companyNumber = Text::digitsOrNull($companyNumber);
        $this->names = OrganisationName::perLanguage($name);
        $this->address = $address;
    }

    public function key(): string
    {
        return $this->key;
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

    public function address(): ?Address
    {
        return $this->address;
    }
}
