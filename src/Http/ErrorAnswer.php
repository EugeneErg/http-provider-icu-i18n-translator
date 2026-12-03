<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Http;

use JsonException;

use function array_filter;
use function implode;
use function is_array;
use function is_string;
use function json_decode;
use function mb_substr;
use function strrchr;
use function substr;

use const JSON_THROW_ON_ERROR;

/**
 * What an error answer says, in the shapes the services use:
 * - {"error": {"message": …, "code": …}} (Google, Azure),
 * - {"error": "invalid_grant", "error_description": …} (OAuth),
 * - {"error": …} (LibreTranslate),
 * - {"message": …} (DeepL),
 * - {"__type": "com.amazonaws…#ThrottlingException", "message": …} (Amazon);
 * else the start of the answer.
 */
final readonly class ErrorAnswer
{
    private function __construct(
        public string $type,
        public string $message,
    ) {
    }

    public function __toString(): string
    {
        return implode(': ', array_filter([$this->type, $this->message], static fn (string $part): bool => $part !== ''));
    }

    public static function read(string $content): self
    {
        try {
            $decoded = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new self('', mb_substr($content, 0, 500));
        }

        if (!is_array($decoded)) {
            return new self('', mb_substr($content, 0, 500));
        }

        $type = $decoded['__type'] ?? null;
        $type = is_string($type) ? substr((string) strrchr('#' . $type, '#'), 1) : '';
        $error = $decoded['error'] ?? null;
        $message = match (true) {
            is_array($error) => $error['message'] ?? null,
            isset($decoded['error_description']) => $decoded['error_description'],
            $error !== null => $error,
            default => $decoded['message'] ?? $decoded['Message'] ?? null,
        };

        return new self($type, is_string($message) ? $message : ($type === '' ? mb_substr($content, 0, 500) : ''));
    }
}
