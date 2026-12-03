<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Markup;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;

use function array_filter;
use function array_map;
use function array_unshift;
use function array_values;
use function count;
use function implode;
use function is_string;
use function ltrim;
use function preg_match;
use function rtrim;

/**
 * The spaces around a pattern, put back around its translation: services drop or change them.
 *
 * @internal
 */
final class Layout
{
    /**
     * @param list<string|Variable> $translated
     * @param array<string|Variable> $source
     *
     * @return list<string|Variable>
     */
    public static function keep(array $translated, array $source): array
    {
        $joined = implode('', array_map(static fn (string|Variable $part): string => $part instanceof Variable ? "\0" : $part, $source));
        preg_match('/\\A(\\s*).*?(\\s*)\\z/su', $joined, $match);
        $leading = $match[1] ?? '';
        $trailing = $match[2] ?? '';

        if ($translated === []) {
            return $leading . $trailing === '' ? [] : [$leading . $trailing];
        }

        $first = $translated[0];

        if (is_string($first)) {
            $translated[0] = $leading . ltrim($first);
        } elseif ($leading !== '') {
            array_unshift($translated, $leading);
        }

        $end = count($translated) - 1;
        $final = $translated[$end];

        if (is_string($final)) {
            $translated[$end] = rtrim($final) . $trailing;
        } elseif ($trailing !== '') {
            $translated[] = $trailing;
        }

        return array_values(array_filter($translated, static fn (string|Variable $part): bool => $part !== ''));
    }
}
