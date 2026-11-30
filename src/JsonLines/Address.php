<?php

namespace Tactics\FodAttest28186\JsonLines;

final class Address
{
    /** @var string|null */
    private $street;

    /** @var string|null */
    private $number;

    /** @var string|null */
    private $box;

    /** @var string|null */
    private $postcode;

    /** @var string|null */
    private $municipality;

    /** @var string */
    private $countryIso2;

    public function __construct(
        ?string $street,
        ?string $number,
        ?string $box,
        ?string $postcode,
        ?string $municipality,
        string $countryIso2
    ) {
        $this->street = Text::orNull($street);
        $this->number = Text::orNull($number);
        $this->box = Text::orNull($box);
        $this->postcode = Text::orNull($postcode);
        $this->municipality = Text::orNull($municipality);
        $this->countryIso2 = strtoupper(trim($countryIso2));
    }

    public function street(): ?string
    {
        return $this->street;
    }

    public function number(): ?string
    {
        return $this->number;
    }

    public function box(): ?string
    {
        return $this->box;
    }

    public function postcode(): ?string
    {
        return $this->postcode;
    }

    public function municipality(): ?string
    {
        return $this->municipality;
    }

    public function countryIso2(): string
    {
        return $this->countryIso2;
    }

    public function isEmpty(): bool
    {
        return $this->countryIso2 === ''
            && $this->street === null
            && $this->number === null
            && $this->box === null
            && $this->postcode === null
            && $this->municipality === null;
    }
}
