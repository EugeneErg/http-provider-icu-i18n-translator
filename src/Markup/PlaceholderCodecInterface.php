<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Markup;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;

/**
 * A pattern as the markup a service keeps untranslated, and back.
 *
 * The answer is read back leniently: what the service did to the placeholders is checked by the translator,
 * text by text, so one bad text of a batch fails alone. The spaces around the source are kept: a translation
 * does not decide the layout around it.
 */
interface PlaceholderCodecInterface
{
    /**
     * @param array<string|Variable> $pattern
     */
    public function encode(array $pattern): string;

    /**
     * @param array<string|Variable> $source the pattern sent
     *
     * @return list<string|Variable>
     */
    public function decode(string $markup, array $source): array;
}
