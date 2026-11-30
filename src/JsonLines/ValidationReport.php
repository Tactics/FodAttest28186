<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * What the export left out and why, and the warnings Belcotax will give.
 */
final class ValidationReport
{
    /** @var SkippedAttest[] */
    private $skippedAttests;

    /** @var InvalidResource[] */
    private $invalidResources;

    /** @var Warning[] */
    private $warnings;

    /**
     * @param SkippedAttest[] $skippedAttests
     * @param InvalidResource[] $invalidResources
     * @param Warning[] $warnings
     */
    public function __construct(array $skippedAttests, array $invalidResources, array $warnings)
    {
        $this->skippedAttests = array_values($skippedAttests);
        $this->invalidResources = array_values($invalidResources);
        $this->warnings = array_values($warnings);
    }

    public function isClean(): bool
    {
        return $this->skippedAttests === [] && $this->invalidResources === [] && $this->warnings === [];
    }

    public function hasSkippedAttests(): bool
    {
        return $this->skippedAttests !== [];
    }

    /**
     * In the order the attests were passed.
     *
     * @return SkippedAttest[]
     */
    public function skippedAttests(): array
    {
        return $this->skippedAttests;
    }

    public function skippedAttest(string $keyBase): ?SkippedAttest
    {
        foreach ($this->skippedAttests as $skipped) {
            if ($skipped->keyBase() === $keyBase) {
                return $skipped;
            }
        }

        return null;
    }

    /**
     * Invalid shared resources (contact, organisator, certifier), each reported once.
     *
     * @return InvalidResource[]
     */
    public function invalidResources(): array
    {
        return $this->invalidResources;
    }

    /**
     * Warnings for every attest passed, written or skipped.
     *
     * @return Warning[]
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /** @return Warning[] */
    public function warningsFor(string $keyBase): array
    {
        return array_values(array_filter($this->warnings, static function (Warning $warning) use ($keyBase): bool {
            return $warning->keyBase() === $keyBase;
        }));
    }
}
