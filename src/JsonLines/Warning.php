<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * A Belcotax warning about a fiscaal attest. Warnings never skip an attest.
 */
final class Warning
{
    /** @var string */
    private $keyBase;

    /** @var Reason */
    private $reason;

    public function __construct(string $keyBase, Reason $reason)
    {
        $this->keyBase = $keyBase;
        $this->reason = $reason;
    }

    public function keyBase(): string
    {
        return $this->keyBase;
    }

    public function reason(): Reason
    {
        return $this->reason;
    }
}
