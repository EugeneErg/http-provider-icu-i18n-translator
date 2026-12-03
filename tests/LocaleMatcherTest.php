<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\HttpProviderIcuI18nTranslator\Languages\LocaleMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The codes of the services the providers speak to.
 *
 * @internal
 */
final class LocaleMatcherTest extends TestCase
{
    private const DEEPL = ['DE', 'EN-GB', 'EN-US', 'PT-BR', 'PT-PT', 'ZH', 'ZH-HANS', 'ZH-HANT'];

    private const GOOGLE = ['de', 'pt', 'pt-PT', 'mni-Mtei', 'zh-CN', 'zh-TW', 'iw'];

    private const AZURE = ['de', 'pt', 'pt-pt', 'fr-ca', 'sr-Latn', 'zh-Hans', 'zh-Hant'];

    private const AMAZON = ['de', 'pt', 'pt-PT', 'es-MX', 'zh', 'zh-TW'];

    /**
     * @param list<string> $codes
     */
    #[Test]
    #[DataProvider('provideTheClosestCodeIsTakenCases')]
    public function theClosestCodeIsTaken(array $codes, string $locale, string|null $code): void
    {
        $this->assertSame($code, (new LocaleMatcher(['en' => 'EN-US', 'pt' => 'PT-PT', 'he' => 'iw']))->match($locale, $codes));
    }

    /**
     * @return iterable<string, array{list<string>, string, string|null}>
     */
    public static function provideTheClosestCodeIsTakenCases(): iterable
    {
        yield 'DeepL plain' => [self::DEEPL, 'de_DE', 'DE'];

        yield 'DeepL British' => [self::DEEPL, 'en_GB', 'EN-GB'];

        yield 'DeepL English by fallback' => [self::DEEPL, 'en', 'EN-US'];

        yield 'DeepL Australian English by fallback' => [self::DEEPL, 'en_AU', 'EN-US'];

        yield 'DeepL Portuguese by fallback' => [self::DEEPL, 'pt', 'PT-PT'];

        yield 'DeepL traditional' => [self::DEEPL, 'zh_TW', 'ZH-HANT'];

        yield 'DeepL simplified' => [self::DEEPL, 'zh_CN', 'ZH-HANS'];

        yield 'Google by region' => [self::GOOGLE, 'pt_PT', 'pt-PT'];

        yield 'Google Brazilian' => [self::GOOGLE, 'pt_BR', 'pt'];

        yield 'Google by script' => [self::GOOGLE, 'mni_Mtei', 'mni-Mtei'];

        yield 'Google traditional by script' => [self::GOOGLE, 'zh_Hant', 'zh-TW'];

        yield 'Google simplified' => [self::GOOGLE, 'zh', 'zh-CN'];

        yield 'Azure European Portuguese' => [self::AZURE, 'pt_PT', 'pt-pt'];

        yield 'Azure Serbian Latin' => [self::AZURE, 'sr_Latn_RS', 'sr-Latn'];

        yield 'Azure traditional by region' => [self::AZURE, 'zh_HK', 'zh-Hant'];

        yield 'Azure simplified' => [self::AZURE, 'zh', 'zh-Hans'];

        yield 'Amazon Mexican Spanish' => [self::AMAZON, 'es_MX', 'es-MX'];

        yield 'Amazon traditional' => [self::AMAZON, 'zh_Hant_TW', 'zh-TW'];

        yield 'Amazon simplified' => [self::AMAZON, 'zh_CN', 'zh'];

        yield 'unknown' => [self::GOOGLE, 'tlh', null];
    }

    #[Test]
    public function aFallbackIsAnOldCodeToo(): void
    {
        $this->assertSame('iw', (new LocaleMatcher(['HE' => 'iw']))->match('he_IL', self::GOOGLE));
        $this->assertNull((new LocaleMatcher())->match('he_IL', self::GOOGLE));
    }

    #[Test]
    public function codesBecomeLocales(): void
    {
        $this->assertSame('zh_Hant', LocaleMatcher::locale('ZH-HANT'));
        $this->assertSame('pt_BR', LocaleMatcher::locale('PT-BR'));
        $this->assertSame('pt_PT', LocaleMatcher::locale('pt-pt'));
        $this->assertSame('en', LocaleMatcher::locale('EN'));
    }
}
