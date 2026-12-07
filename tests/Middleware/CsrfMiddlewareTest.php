<?php

namespace Traq\Tests\Middleware;

use Avalon\Http\Request;
use Avalon\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Traq\Middleware\CsrfMiddleware;
use Traq\Tests\Support\InspectsResponses;

class CsrfMiddlewareTest extends TestCase
{
    use InspectsResponses;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->setRequestMethod('POST');
        Request::$post = [];
        Request::$headers = [];
        Request::$attributes = [];
    }

    // Request::$method is private; it's otherwise only ever set from $_SERVER.
    private function setRequestMethod(string $method): void
    {
        (new ReflectionProperty(Request::class, 'method'))->setValue(null, $method);
    }

    private function runMiddleware(CsrfMiddleware $middleware = new CsrfMiddleware()): array
    {
        $called = false;

        $response = $middleware->run(function () use (&$called) {
            $called = true;

            return new Response('next', Response::HTTP_OK);
        });

        return [$called, $response];
    }

    public static function safeMethods(): array
    {
        return [['GET'], ['HEAD'], ['OPTIONS']];
    }

    #[DataProvider('safeMethods')]
    public function testSafeMethodsBypassTheCheck(string $method): void
    {
        $this->setRequestMethod($method);

        [$called] = $this->runMiddleware();

        $this->assertTrue($called);
    }

    public function testApiRequestsBypassTheCheck(): void
    {
        Request::$attributes['is_api'] = true;

        [$called] = $this->runMiddleware();

        $this->assertTrue($called);
    }

    public function testMissingTokenIsRejected(): void
    {
        Request::$headers['ACCEPT'] = 'application/json';

        [$called, $response] = $this->runMiddleware();

        $this->assertFalse($called);
        $this->assertSame(403, $this->statusOf($response));
    }

    public function testEmptyTokenIsRejected(): void
    {
        $_SESSION['csrf_token'] = 'the-real-token';
        Request::$post['_csrf_token'] = '';
        Request::$headers['ACCEPT'] = 'application/json';

        [$called] = $this->runMiddleware();

        $this->assertFalse($called);
    }

    public function testWrongTokenIsRejected(): void
    {
        $_SESSION['csrf_token'] = 'the-real-token';
        Request::$post['_csrf_token'] = 'a-forged-token';
        Request::$headers['ACCEPT'] = 'application/json';

        [$called, $response] = $this->runMiddleware();

        $this->assertFalse($called);
        $this->assertSame(403, $this->statusOf($response));
        $this->assertJson($this->contentOf($response));
    }

    public function testValidTokenInThePostBodyIsAccepted(): void
    {
        $_SESSION['csrf_token'] = 'the-real-token';
        Request::$post['_csrf_token'] = 'the-real-token';

        [$called] = $this->runMiddleware();

        $this->assertTrue($called);
    }

    public function testValidTokenInTheHeaderIsAccepted(): void
    {
        $_SESSION['csrf_token'] = 'the-real-token';
        Request::$headers['X-CSRF-TOKEN'] = 'the-real-token';

        [$called] = $this->runMiddleware();

        $this->assertTrue($called);
    }

    public function testHeaderTokenTakesPrecedenceOverPostBody(): void
    {
        $_SESSION['csrf_token'] = 'the-real-token';
        Request::$headers['X-CSRF-TOKEN'] = 'the-real-token';
        Request::$post['_csrf_token'] = 'a-forged-token';

        [$called] = $this->runMiddleware();

        $this->assertTrue($called);
    }
}
