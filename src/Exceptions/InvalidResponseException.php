<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Exceptions;

use RuntimeException;

/**
 * The service answered something the provider does not understand.
 */
final class InvalidResponseException extends RuntimeException implements ProviderExceptionInterface
{
}
