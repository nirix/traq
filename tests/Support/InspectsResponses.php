<?php

namespace Traq\Tests\Support;

use Avalon\Http\Response;
use ReflectionProperty;

/**
 * Reads the protected content/statusCode off an Avalon Response without
 * having to send() it (which would emit real HTTP headers).
 */
trait InspectsResponses
{
    private function statusOf(Response $response): int
    {
        return (new ReflectionProperty($response, 'statusCode'))->getValue($response);
    }

    private function contentOf(Response $response): string
    {
        return (new ReflectionProperty($response, 'content'))->getValue($response);
    }
}
