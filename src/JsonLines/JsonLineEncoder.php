<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * @internal
 */
final class JsonLineEncoder
{
    private const STRING_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    /**
     * @param array<string|int, mixed> $record
     */
    public static function encode(array $record): string
    {
        return self::value($record);
    }

    /**
     * @param mixed $value
     */
    private static function value($value): string
    {
        if ($value instanceof JsonNumber) {
            return $value->literal();
        }
        if (is_array($value)) {
            return self::isList($value) ? self::list($value) : self::object($value);
        }

        return json_encode((string) $value, self::STRING_FLAGS);
    }

    /**
     * @param array<int, mixed> $values
     */
    private static function list(array $values): string
    {
        return '[' . implode(',', array_map([self::class, 'value'], $values)) . ']';
    }

    /**
     * @param array<string|int, mixed> $properties
     */
    private static function object(array $properties): string
    {
        $pairs = [];
        foreach ($properties as $name => $value) {
            $pairs[] = json_encode((string) $name, self::STRING_FLAGS) . ':' . self::value($value);
        }

        return '{' . implode(',', $pairs) . '}';
    }

    /**
     * @param array<string|int, mixed> $value
     */
    private static function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }
}
