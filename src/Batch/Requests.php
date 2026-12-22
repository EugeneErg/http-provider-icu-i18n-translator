<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Batch;

use Closure;
use EugeneErg\HttpProviderIcuI18nTranslator\Markup\PlaceholderCodecInterface;
use EugeneErg\HttpProviderIcuI18nTranslator\Markup\Words;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationRequest;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationResult;
use EugeneErg\IcuI18nTranslator\ValueObjects\Translated;
use Exception;

/**
 * A request of the translator as the requests a service takes.
 *
 * Texts without words are not sent. When the service fails midway (its quota has run out), what it translated
 * is kept and the rest are failures, not asked any more: they go to the next provider. A text the service
 * left out of its answer is a failure alone.
 */
final readonly class Requests
{
    /**
     * @param Closure(string): int $size of a text in markup, as the limit of the service counts it
     * @param bool $contexts whether the service takes a context: it is one for all texts of a request, so texts
     *                       of different contexts go apart
     */
    public function __construct(
        private PlaceholderCodecInterface $markup,
        private Chunks $chunks,
        private Closure $size,
        private bool $contexts = false,
    ) {
    }

    /**
     * @param Closure(list<string>, string|null): list<Answer> $send texts in markup and their context
     *
     * @throws Exception the service translated nothing
     */
    public function translate(TranslationRequest $request, Closure $send): TranslationResult
    {
        $unchanged = [];

        /** @var array<array-key, array<int, string>> $encoded by context: "7" is an integer key */
        $encoded = [];

        foreach ($request->texts as $index => $text) {
            if (Words::in($text->pattern)) {
                $context = $this->contexts ? (string) $text->context : '';
                $encoded[$context][$index] = $this->markup->encode($text->pattern);
            } else {
                $unchanged[$index] = new Translated($text->pattern);
            }
        }

        $translated = [];
        $failure = null;

        foreach ($encoded as $context => $texts) {
            foreach ($this->chunks->split($texts, $this->size) as $chunk) {
                try {
                    $answers = $send(array_values($chunk), $context === '' ? null : (string) $context);
                } catch (Exception $exception) {
                    if ($translated === []) {
                        throw $exception;
                    }

                    $failure = $exception;

                    break 2;
                }

                foreach (array_keys($chunk) as $position => $index) {
                    if (isset($answers[$position])) {
                        $translated[$index] = new Translated(
                            $this->markup->decode($answers[$position]->text, $request->texts[$index]->pattern),
                            $answers[$position]->locale,
                        );
                    }
                }
            }
        }

        $translated += $unchanged;

        return new TranslationResult(
            $translated,
            $failure === null ? [] : array_map(static fn (): Exception => $failure, array_diff_key($request->texts, $translated)),
        );
    }
}
