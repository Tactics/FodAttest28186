<?php

namespace Tactics\FodAttest28186\JsonLines;

/**
 * @internal
 */
final class OrganisationName
{
    /**
     * @param string|array<string, string> $name
     *
     * @return array<string, string>
     */
    public static function perLanguage($name): array
    {
        $names = is_array($name) ? $name : ['nl' => $name];
        $result = [];
        foreach ($names as $language => $value) {
            $value = Text::orNull($value);
            if ($value !== null) {
                $result[strtolower($language)] = $value;
            }
        }

        return $result;
    }
}
