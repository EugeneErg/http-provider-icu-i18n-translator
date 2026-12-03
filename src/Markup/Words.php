<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Markup;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;

use function is_string;
use function preg_match;

/**
 * Whether a service is needed at all: variables, spaces, digits and punctuation stay as they are in every
 * language, and a request for them would cost characters for nothing.
 */
final class Words
{
    /**
     * @param array<string|Variable> $pattern
     */
    public static function in(array $pattern): bool
    {
        foreach ($pattern as $part) {
            if (is_string($part) && preg_match('/\\p{L}/u', $part) === 1) {
                return true;
            }
        }

        return false;
    }
}
