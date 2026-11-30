<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The sender's contact person (written as resource "c"). Required on every fiche.
 *
 * The constructor only normalises its input. Schema-level checks (key length at most 255, e-mail, language,
 * phone formats, names) are done by the validation step, not here.
 */
final class Contact
{
    /** @var string */
    private $key;

    /** @var string */
    private $email;

    /** @var string */
    private $language;

    /** @var string[] */
    private $firstNames;

    /** @var string[] */
    private $lastNames;

    /** @var string|null */
    private $mobilePhone;

    /** @var string|null */
    private $landlinePhone;

    /**
     * @param string $language nl, fr or de
     * @param string|string[]|null $firstNames
     * @param string|string[]|null $lastNames
     * @param string|null $mobilePhone international format, e.g. +32470123456
     * @param string|null $landlinePhone international format, e.g. +3232000000
     */
    public function __construct(
        string $key,
        string $email,
        string $language,
        $firstNames = null,
        $lastNames = null,
        ?string $mobilePhone = null,
        ?string $landlinePhone = null
    ) {
        $this->key = $key;
        $this->email = trim($email);
        $this->language = strtolower(trim($language));
        $this->firstNames = Text::names($firstNames);
        $this->lastNames = Text::names($lastNames);
        $this->mobilePhone = Text::orNull($mobilePhone);
        $this->landlinePhone = Text::orNull($landlinePhone);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function language(): string
    {
        return $this->language;
    }

    /** @return string[] */
    public function firstNames(): array
    {
        return $this->firstNames;
    }

    /** @return string[] */
    public function lastNames(): array
    {
        return $this->lastNames;
    }

    public function mobilePhone(): ?string
    {
        return $this->mobilePhone;
    }

    public function landlinePhone(): ?string
    {
        return $this->landlinePhone;
    }
}
