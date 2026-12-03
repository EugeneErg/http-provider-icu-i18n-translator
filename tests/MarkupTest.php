<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\HttpProviderIcuI18nTranslator\Markup\HtmlPlaceholders;
use EugeneErg\HttpProviderIcuI18nTranslator\Markup\Words;
use EugeneErg\HttpProviderIcuI18nTranslator\Markup\XmlPlaceholders;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class MarkupTest extends TestCase
{
    #[Test]
    public function htmlKeepsVariablesInUntranslatedSpans(): void
    {
        $html = new HtmlPlaceholders();

        $this->assertSame('Tom &amp; <span translate="no">0</span> say "1 &lt; 2"<br>bye', $html->encode(['Tom & ', new Variable(0), " say \"1 < 2\"\r\nbye"]));
        $this->assertEquals(
            ['Том & ', new Variable(0), " «1 < 2»\nпока"],
            $html->decode('Том &amp; <span translate="no">0</span> &laquo;1 &lt; 2&raquo; <br /> пока', ['Tom & ', new Variable(0), " \"1 < 2\"\nbye"]),
        );
        $this->assertEquals(["it's"], $html->decode('it&#39;s', ["it's"]));
        $this->assertEquals(
            [new Variable(1), ' и ', new Variable(0)],
            $html->decode("<SPAN translate='no'> 1 </SPAN> и <span translate=no>0</span>", [new Variable(0), ' and ', new Variable(1)]),
        );
    }

    #[Test]
    public function xmlKeepsVariablesInEmptyTags(): void
    {
        $xml = new XmlPlaceholders();

        $this->assertSame('Tom &amp; <x id="0"/> say "1 &lt; 2"', $xml->encode(['Tom & ', new Variable(0), ' say "1 < 2"']));
        $this->assertEquals(
            ['Том &amp; ', new Variable(0), ' "1 < 2"'],
            $xml->decode('Том &amp;amp; <x id="0"/> &quot;1 &lt; 2&quot;', ['Tom & ', new Variable(0), ' "1 < 2"']),
        );
        $this->assertEquals(
            [new Variable(1), ' и ', new Variable(0)],
            $xml->decode("<x id='1'></x> и <x  id=\"0\" />", [new Variable(0), ' and ', new Variable(1)]),
        );
        $this->assertSame('<ph id="3"/>', (new XmlPlaceholders('ph'))->encode([new Variable(3)]));
    }

    #[Test]
    public function theSpacesAroundTheSourceAreKept(): void
    {
        $html = new HtmlPlaceholders();

        $this->assertEquals(['  Привет '], $html->decode('Привет', ['  Hello ']));
        $this->assertEquals([' ', new Variable(0), ' '], $html->decode('<span translate="no">0</span>', [' ', new Variable(0), ' ']));
        $this->assertEquals([' ', new Variable(0), " мир\n"], (new XmlPlaceholders())->decode(' <x id="0"/> мир ', [' ', new Variable(0), " world\n"]));
        $this->assertEquals(['мир'], $html->decode(' мир ', [new Variable(0), 'world']));
        $this->assertEquals(['  '], $html->decode('', ['  ']));
        $this->assertSame([], $html->decode('', ['x']));
    }

    #[Test]
    public function aTextWithoutLettersNeedsNoTranslation(): void
    {
        $this->assertFalse(Words::in([new Variable(0), ' – 42 %']));
        $this->assertTrue(Words::in([new Variable(0), ' ok']));
        $this->assertTrue(Words::in(['день']));
    }
}
