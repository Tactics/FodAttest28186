<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * A shared resource (contact, organisator or certifier) that is invalid. Reported once; every fiscaal attest that
 * uses it is skipped with a single reason pointing here (contact_invalid, organisator_invalid or certifier_invalid).
 * An invalid contact is reported even when no fiscaal attest uses it (skippedKeyBases() is then empty).
 */
final class InvalidResource
{
    public const CONTACT = 'contact';
    public const ORGANISATOR = 'organisator';
    public const CERTIFIER = 'certifier';

    /** @var string */
    private $role;

    /** @var string */
    private $key;

    /** @var Reason[] */
    private $reasons;

    /** @var string[] */
    private $skippedKeyBases;

    /**
     * @param Reason[] $reasons
     * @param string[] $skippedKeyBases
     */
    public function __construct(string $role, string $key, array $reasons, array $skippedKeyBases)
    {
        $this->role = $role;
        $this->key = $key;
        $this->reasons = array_values($reasons);
        $this->skippedKeyBases = array_values($skippedKeyBases);
    }

    /**
     * contact, organisator or certifier
     */
    public function role(): string
    {
        return $this->role;
    }

    public function key(): string
    {
        return $this->key;
    }

    /** @return Reason[] */
    public function reasons(): array
    {
        return $this->reasons;
    }

    /**
     * The key bases of the fiscaal attests skipped because of this resource.
     *
     * @return string[]
     */
    public function skippedKeyBases(): array
    {
        return $this->skippedKeyBases;
    }
}
