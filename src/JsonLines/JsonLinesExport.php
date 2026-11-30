<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The result of an export: the JSON Lines file content and the fichesleutels it contains.
 */
final class JsonLinesExport
{
    /** @var string[] */
    private $lines;

    /** @var string[] */
    private $ficheKeys;

    /**
     * @param string[] $lines
     * @param string[] $ficheKeys
     */
    public function __construct(array $lines, array $ficheKeys)
    {
        $this->lines = $lines;
        $this->ficheKeys = $ficheKeys;
    }

    /**
     * UTF-8 JSON Lines, one record per line, every line ending in "\n".
     */
    public function content(): string
    {
        return $this->lines === [] ? '' : implode("\n", $this->lines) . "\n";
    }

    /** @return string[] */
    public function ficheKeys(): array
    {
        return $this->ficheKeys;
    }
}
