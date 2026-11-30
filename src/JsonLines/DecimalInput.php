<?php

namespace Tactics\FodAttest28186\JsonLines;

use InvalidArgumentException;

/**
 * @internal
 */
final class DecimalInput
{
    /**
     * @param mixed $value
     *
     * @return array{negative: bool, integer: string, fraction: string}
     */
    public static function parse($value, string $field): array
    {
        if (is_int($value)) {
            $value = (string) $value;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('Pass the %s as a decimal string or an integer, never as a float', $field));
        }
        if (!preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', trim($value), $matches)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid decimal %s', $value, $field));
        }

        return [
            'negative' => $matches[1] === '-',
            'integer' => ltrim($matches[2], '0') ?: '0',
            'fraction' => isset($matches[3]) ? $matches[3] : '',
        ];
    }
}
