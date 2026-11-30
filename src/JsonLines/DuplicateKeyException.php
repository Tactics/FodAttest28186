<?php

namespace Tactics\FodAttest28186\JsonLines;

use InvalidArgumentException;

/**
 * A key is used for two different records in one file. Belcotax requires keys to be unique across the whole file.
 * The message names the key only, never the record data.
 */
final class DuplicateKeyException extends InvalidArgumentException
{
    public static function differentResource(string $key): self
    {
        return new self(sprintf('Key "%s" is used for two resources with different data; keys must be unique across the whole file', $key));
    }

    public static function fiche(string $key): self
    {
        return new self(sprintf('Fiche key "%s" is already used in this file; keys must be unique across the whole file', $key));
    }

    public static function resourceUsedByFiche(string $key): self
    {
        return new self(sprintf('Resource key "%s" is already used as a fiche key; keys must be unique across the whole file', $key));
    }
}
