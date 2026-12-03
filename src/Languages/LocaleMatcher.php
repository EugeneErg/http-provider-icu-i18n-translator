<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Languages;

use Locale;

use function in_array;
use function strtolower;

/**
 * The closest code a service has for an ICU locale, case aside: by script ("sr_Latn" → "sr-Latn"), by region
 * ("pt_BR" → "pt-BR", "en_GB" → "EN-GB"), else the language ("de_AT" → "de"), else a fallback the service
 * names ("en" → "EN-US" for DeepL).
 *
 * Chinese is traditional when written in Hant or in Taiwan, Hong Kong or Macau ("zh-Hant", else "zh-TW"),
 * simplified otherwise ("zh-Hans", else "zh-CN", else plain "zh").
 */
final readonly class LocaleMatcher
{
    private const TRADITIONAL_REGIONS = ['TW', 'HK', 'MO'];

    /**
     * @var array<string, string>
     */
    private array $fallbacks;

    /**
     * @param array<string, string> $fallbacks by language, the code to take when the service has none of the
     *                                         language itself: ['en' => 'EN-US', 'pt' => 'PT-PT']
     */
    public function __construct(array $fallbacks = [])
    {
        $lower = [];

        foreach ($fallbacks as $language => $code) {
            $lower[strtolower($language)] = $code;
        }

        $this->fallbacks = $lower;
    }

    /**
     * The ICU locale of a code of a service ("zh-Hant" → "zh_Hant", "PT-BR" → "pt_BR").
     */
    public static function locale(string $code): string
    {
        return Locale::canonicalize(strtolower($code)) ?? $code;
    }

    /**
     * @param iterable<string> $codes the codes of the service
     *
     * @return string|null one of the codes as the service writes it
     */
    public function match(string $locale, iterable $codes): string|null
    {
        $byCode = [];

        foreach ($codes as $code) {
            $byCode[strtolower($code)] = $code;
        }

        foreach ($this->candidates($locale) as $candidate) {
            if (isset($byCode[$candidate])) {
                return $byCode[$candidate];
            }
        }

        return null;
    }

    /**
     * @return list<string> in lower case, the closest first
     */
    private function candidates(string $locale): array
    {
        $language = strtolower(Locale::getPrimaryLanguage($locale) ?? $locale);
        $script = strtolower(Locale::getScript($locale) ?? '');
        $region = Locale::getRegion($locale) ?? '';
        $candidates = [];

        if ($language === 'zh') {
            $candidates = $script === 'hant' || ($script === '' && in_array($region, self::TRADITIONAL_REGIONS, true))
                ? ['zh-hant', 'zh-tw']
                : ['zh-hans', 'zh-cn'];
        }

        if ($script !== '') {
            $candidates[] = "{$language}-{$script}";
        }

        if ($region !== '') {
            $candidates[] = $language . '-' . strtolower($region);
        }

        $candidates[] = $language;

        if (isset($this->fallbacks[$language])) {
            $candidates[] = strtolower($this->fallbacks[$language]);
        }

        return $candidates;
    }
}
