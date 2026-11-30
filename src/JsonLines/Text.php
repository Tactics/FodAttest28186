<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * @internal
 */
final class Text
{
    public static function orNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function digitsOrNull(?string $value): ?string
    {
        return $value === null ? null : self::orNull(preg_replace('/\D/', '', $value));
    }

    /**
     * @param string|string[]|null $names
     *
     * @return string[]
     */
    public static function names($names): array
    {
        $result = [];
        foreach ((array) $names as $name) {
            $name = self::orNull($name);
            if ($name !== null) {
                $result[] = $name;
            }
        }

        return $result;
    }

    public static function length(string $value): int
    {
        return (int) preg_match_all('/./su', $value);
    }
}
