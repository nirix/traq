<?php

namespace Traq\Tests\Middleware;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Traq\Middleware\UserMiddleware;

class UserMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_API_KEY']);
    }

    private function apiKey(): ?string
    {
        return (new ReflectionMethod(UserMiddleware::class, 'getApiKey'))->invoke(new UserMiddleware());
    }

    public function testReturnsNullWhenHeaderIsMissing(): void
    {
        unset($_SERVER['HTTP_X_API_KEY']);

        $this->assertNull($this->apiKey());
    }

    public function testReturnsTheRawKeyWhenThereIsNoBearerPrefix(): void
    {
        $_SERVER['HTTP_X_API_KEY'] = 'abc123';

        $this->assertSame('abc123', $this->apiKey());
    }

    public function testStripsTheBearerPrefix(): void
    {
        $_SERVER['HTTP_X_API_KEY'] = 'Bearer abc123';

        $this->assertSame('abc123', $this->apiKey());
    }

    public function testTrimsWhitespaceAfterTheBearerPrefix(): void
    {
        $_SERVER['HTTP_X_API_KEY'] = 'Bearer   abc123  ';

        $this->assertSame('abc123', $this->apiKey());
    }

    public function testEmptyHeaderIsReturnedAsIs(): void
    {
        $_SERVER['HTTP_X_API_KEY'] = '';

        $this->assertSame('', $this->apiKey());
    }
}
