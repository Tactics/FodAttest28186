<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * The result of an export: the JSON Lines file content, the fichesleutels it contains and the validation report.
 */
final class JsonLinesExport
{
    /** @var string[] */
    private $lines;

    /** @var string[] */
    private $ficheKeys;

    /** @var ValidationReport */
    private $report;

    /**
     * @param string[] $lines
     * @param string[] $ficheKeys
     */
    public function __construct(array $lines, array $ficheKeys, ValidationReport $report)
    {
        $this->lines = $lines;
        $this->ficheKeys = $ficheKeys;
        $this->report = $report;
    }

    /**
     * UTF-8 JSON Lines, one record per line, every line ending in "\n". Empty when no attest is valid.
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

    public function report(): ValidationReport
    {
        return $this->report;
    }
}
