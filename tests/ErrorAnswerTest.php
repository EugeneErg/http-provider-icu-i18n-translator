<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\HttpProviderIcuI18nTranslator\Http\ErrorAnswer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ErrorAnswerTest extends TestCase
{
    #[Test]
    #[DataProvider('provideTheShapesOfTheServicesAreReadCases')]
    public function theShapesOfTheServicesAreRead(string $content, string $type, string $message): void
    {
        $error = ErrorAnswer::read($content);

        $this->assertSame([$type, $message], [$error->type, $error->message]);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideTheShapesOfTheServicesAreReadCases(): iterable
    {
        yield 'Google, Azure' => ['{"error":{"code":403,"message":"API key not valid."}}', '', 'API key not valid.'];

        yield 'OAuth' => ['{"error":"invalid_grant","error_description":"Invalid JWT."}', '', 'Invalid JWT.'];

        yield 'LibreTranslate' => ['{"error":"Invalid API key"}', '', 'Invalid API key'];

        yield 'DeepL' => ['{"message":"Quota Exceeded"}', '', 'Quota Exceeded'];

        yield 'Amazon' => ['{"__type":"com.amazonaws.translate#ThrottlingException","message":"Rate exceeded"}', 'ThrottlingException', 'Rate exceeded'];

        yield 'Amazon, capital' => ['{"__type":"AccessDeniedException","Message":"No access"}', 'AccessDeniedException', 'No access'];

        yield 'a type alone' => ['{"__type":"InvalidRequestException"}', 'InvalidRequestException', ''];

        yield 'unknown JSON' => ['{"odd":true}', '', '{"odd":true}'];

        yield 'a scalar' => ['"odd"', '', '"odd"'];

        yield 'not JSON' => ['<html>', '', '<html>'];
    }

    #[Test]
    public function typeAndMessageAreJoined(): void
    {
        $this->assertSame('ThrottlingException: Rate exceeded', (string) ErrorAnswer::read('{"__type":"ThrottlingException","message":"Rate exceeded"}'));
        $this->assertSame('InvalidRequestException', (string) ErrorAnswer::read('{"__type":"InvalidRequestException"}'));
        $this->assertSame('Bad', (string) ErrorAnswer::read('{"message":"Bad"}'));
    }
}
