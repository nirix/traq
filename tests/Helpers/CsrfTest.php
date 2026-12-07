<?php

namespace Traq\Tests\Helpers;

use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testGeneratesATokenWhenSessionIsEmpty(): void
    {
        $token = csrf_token();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, $_SESSION['csrf_token']);
    }

    public function testReturnsTheExistingSessionToken(): void
    {
        $_SESSION['csrf_token'] = 'existing-token';

        $this->assertSame('existing-token', csrf_token());
    }

    public function testRegenerateAlwaysProducesAFreshToken(): void
    {
        $_SESSION['csrf_token'] = 'existing-token';

        $new = regenerate_csrf_token();

        $this->assertNotSame('existing-token', $new);
        $this->assertSame($new, $_SESSION['csrf_token']);
    }

    public function testCsrfFieldCarriesTheCurrentToken(): void
    {
        $_SESSION['csrf_token'] = 'existing-token';

        $field = csrf_field();

        $this->assertStringStartsWith('<input type="hidden" name="_csrf_token" value="', $field);
        $this->assertStringContainsString('existing-token', $field);
    }

    public function testCsrfFieldEscapesTheToken(): void
    {
        // The token is attacker-controlled only if session fixation is possible
        // elsewhere, but the field must still not break out of the attribute.
        $_SESSION['csrf_token'] = '"><script>alert(1)</script>';

        $this->assertStringNotContainsString('<script>', csrf_field());
    }
}
