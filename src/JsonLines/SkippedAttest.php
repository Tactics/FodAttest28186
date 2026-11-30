<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * A fiscaal attest that is not written, none of its fiches, with every reason found.
 */
final class SkippedAttest
{
    /** @var string */
    private $keyBase;

    /** @var Reason[] */
    private $reasons;

    /**
     * @param Reason[] $reasons
     */
    public function __construct(string $keyBase, array $reasons)
    {
        $this->keyBase = $keyBase;
        $this->reasons = array_values($reasons);
    }

    public function keyBase(): string
    {
        return $this->keyBase;
    }

    /** @return Reason[] */
    public function reasons(): array
    {
        return $this->reasons;
    }
}
