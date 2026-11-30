<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * @internal A JSON number written exactly as given, so amounts keep their decimals without passing through a float.
 */
final class JsonNumber
{
    /** @var string */
    private $literal;

    public function __construct(string $literal)
    {
        $this->literal = $literal;
    }

    public function literal(): string
    {
        return $this->literal;
    }
}
