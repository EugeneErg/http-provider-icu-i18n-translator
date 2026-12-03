<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Markup;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;

use function html_entity_decode;
use function htmlspecialchars;
use function preg_replace;
use function preg_split;
use function str_replace;

use const ENT_HTML5;
use const ENT_NOQUOTES;
use const ENT_QUOTES;
use const PREG_SPLIT_DELIM_CAPTURE;

/**
 * HTML, for the services that keep `translate="no"` untranslated (Google, Azure, Amazon, LibreTranslate): a
 * variable is `<span translate="no">0</span>`, the text is escaped, and a line break is a `<br>` (HTML would
 * fold it into a space).
 */
final class HtmlPlaceholders implements PlaceholderCodecInterface
{
    private const PLACEHOLDER = '~<span\\s+translate\\s*=\\s*["\']?no["\']?\\s*>\\s*(\\d+)\\s*</span\\s*>~i';

    public function encode(array $pattern): string
    {
        $html = '';

        foreach ($pattern as $part) {
            $html .= $part instanceof Variable
                ? '<span translate="no">' . $part->value . '</span>'
                : str_replace("\n", '<br>', htmlspecialchars(str_replace("\r\n", "\n", $part), ENT_NOQUOTES|ENT_HTML5, 'UTF-8'));
        }

        return $html;
    }

    public function decode(string $markup, array $source): array
    {
        $parts = preg_split(self::PLACEHOLDER, $markup, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = [];

        foreach ($parts === false ? [$markup] : $parts as $position => $part) {
            if ($position % 2 === 1) {
                $result[] = new Variable((int) $part);
            } elseif ($part !== '') {
                $text = preg_replace('~\\s*<br\\s*/?>\\s*~i', "\n", $part) ?? $part;
                $result[] = html_entity_decode($text, ENT_QUOTES|ENT_HTML5, 'UTF-8');
            }
        }

        return Layout::keep($result, $source);
    }
}
