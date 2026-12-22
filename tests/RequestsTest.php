<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\HttpProviderIcuI18nTranslator\Batch\Answer;
use EugeneErg\HttpProviderIcuI18nTranslator\Batch\Chunks;
use EugeneErg\HttpProviderIcuI18nTranslator\Batch\Requests;
use EugeneErg\HttpProviderIcuI18nTranslator\Exceptions\TransportException;
use EugeneErg\HttpProviderIcuI18nTranslator\Markup\HtmlPlaceholders;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\SourceText;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationRequest;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;
use EugeneErg\IcuI18nTranslator\ValueObjects\Translated;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class RequestsTest extends TestCase
{
    /**
     * @var list<array{list<string>, string|null}> what was sent
     */
    private array $sent = [];

    #[Test]
    public function textsAreSplitAndPutBackByTheirNumbers(): void
    {
        $requests = new Requests(new HtmlPlaceholders(), new Chunks(2, 1000), strlen(...));

        $result = $requests->translate(new TranslationRequest([
            4 => new SourceText(['a & b'], 'menu'),
            5 => new SourceText([new Variable(0), ' %'], 'menu'),
            6 => new SourceText(['c']),
            7 => new SourceText([' d ']),
        ], 'ru'), $this->upper(...));

        $this->assertSame([[['a &amp; b', 'c'], null], [[' d '], null]], $this->sent);
        $this->assertEquals([
            4 => new Translated(['A & B'], 'pt_BR'),
            6 => new Translated(['C'], 'pt_BR'),
            7 => new Translated([' D '], 'pt_BR'),
            5 => new Translated([new Variable(0), ' %']),
        ], $result->translated);
        $this->assertSame([], $result->failures);
    }

    #[Test]
    public function textsOfDifferentContextsGoApartWhenTheServiceTakesOne(): void
    {
        $requests = new Requests(new HtmlPlaceholders(), new Chunks(10, 1000), strlen(...), contexts: true);

        $result = $requests->translate(new TranslationRequest([
            new SourceText(['open'], 'menu'),
            new SourceText(['open'], '7'),
            new SourceText(['open']),
            new SourceText(['close'], 'menu'),
        ], 'ru', 'en'), $this->upper(...));

        $this->assertSame([[['open', 'close'], 'menu'], [['open'], '7'], [['open'], null]], $this->sent);
        $this->assertCount(4, $result->translated);
    }

    #[Test]
    public function whatIsTranslatedBeforeTheQuotaEndsIsKept(): void
    {
        $requests = new Requests(new HtmlPlaceholders(), new Chunks(1, 1000), strlen(...));
        $quota = new TransportException('quota');
        $asked = 0;

        $result = $requests->translate(
            new TranslationRequest([new SourceText(['a']), new SourceText(['b']), new SourceText(['c']), new SourceText(['1'])], 'ru', 'en'),
            static function () use (&$asked, $quota): array {
                return ++$asked === 1 ? [new Answer('A')] : throw $quota;
            },
        );

        $this->assertEquals([0 => new Translated(['A']), 3 => new Translated(['1'])], $result->translated);
        $this->assertSame([1 => $quota, 2 => $quota], $result->failures);
        $this->assertSame(2, $asked);
    }

    #[Test]
    public function aServiceThatTranslatedNothingThrows(): void
    {
        $this->expectException(TransportException::class);

        (new Requests(new HtmlPlaceholders(), new Chunks(1, 1000), strlen(...)))->translate(
            new TranslationRequest([new SourceText(['1']), new SourceText(['a'])], 'ru', 'en'),
            static fn (): array => throw new TransportException('down'),
        );
    }

    #[Test]
    public function aTextLeftOutOfTheAnswerIsNotTranslated(): void
    {
        $result = (new Requests(new HtmlPlaceholders(), new Chunks(2, 1000), strlen(...)))->translate(
            new TranslationRequest([new SourceText(['a']), new SourceText(['b'])], 'ru', 'en'),
            static fn (): array => [new Answer('A')],
        );

        $this->assertSame([0], array_keys($result->translated));
    }

    /**
     * @param list<string> $texts
     *
     * @return list<Answer>
     */
    private function upper(array $texts, string|null $context): array
    {
        $this->sent[] = [$texts, $context];

        return array_map(static fn (string $text): Answer => new Answer(strtoupper($text), 'pt_BR'), $texts);
    }
}
