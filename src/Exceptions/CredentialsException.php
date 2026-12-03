<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Exceptions;

use RuntimeException;

/**
 * Credentials that cannot be found, read or used.
 */
final class CredentialsException extends RuntimeException implements ProviderExceptionInterface
{
}
