<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Markup;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\Variable;

use function html_entity_decode;
use function htmlspecialchars;
use function preg_quote;
use function preg_split;

use const ENT_NOQUOTES;
use const ENT_QUOTES;
use const ENT_XML1;
use const PREG_SPLIT_DELIM_CAPTURE;

/**
 * XML, for the services told which tags to leave alone (DeepL's ignore_tags): a variable is an empty tag
 * `<x id="0"/>`, the text is escaped.
 */
final readonly class XmlPlaceholders implements PlaceholderCodecInterface
{
    public function __construct(public string $tag = 'x')
    {
    }

    public function encode(array $pattern): string
    {
        $xml = '';

        foreach ($pattern as $part) {
            $xml .= $part instanceof Variable
                ? '<' . $this->tag . ' id="' . $part->value . '"/>'
                : htmlspecialchars($part, ENT_XML1|ENT_NOQUOTES, 'UTF-8');
        }

        return $xml;
    }

    public function decode(string $markup, array $source): array
    {
        $tag = preg_quote($this->tag, '~');
        $parts = preg_split("~<{$tag}\\s+id\\s*=\\s*[\"'](\\d+)[\"']\\s*(?:/>|>\\s*</{$tag}\\s*>)~", $markup, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = [];

        foreach ($parts === false ? [$markup] : $parts as $position => $part) {
            if ($position % 2 === 1) {
                $result[] = new Variable((int) $part);
            } elseif ($part !== '') {
                $result[] = html_entity_decode($part, ENT_XML1|ENT_QUOTES, 'UTF-8');
            }
        }

        return Layout::keep($result, $source);
    }
}
