<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Batch;

/**
 * What a service answered for one text.
 */
final readonly class Answer
{
    /**
     * @param string $text the translation in the markup the text was sent in
     * @param string|null $locale the language of the text as an ICU locale, when the service detected it
     */
    public function __construct(
        public string $text,
        public string|null $locale = null,
    ) {
    }
}
