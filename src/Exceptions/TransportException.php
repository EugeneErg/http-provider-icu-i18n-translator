<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The service could not be reached or refused: a network error, or an HTTP error status after the retries.
 * Its code is the status (0 for a network error), errorType the type the service named, if any, answer the start
 * of the answer as it came: services put more there than the message tells.
 */
final class TransportException extends RuntimeException implements ProviderExceptionInterface
{
    public function __construct(
        string $message,
        int $status = 0,
        public readonly string $errorType = '',
        Throwable|null $previous = null,
        public readonly string $answer = '',
    ) {
        parent::__construct($message, $status, $previous);
    }
}
