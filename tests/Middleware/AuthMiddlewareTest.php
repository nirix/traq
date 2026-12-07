<?php

namespace Traq\Tests\Middleware;

use Avalon\Http\Request;
use Avalon\Http\Response;
use PHPUnit\Framework\TestCase;
use Traq\Middleware\AuthMiddleware;
use Traq\Models\Project;
use Traq\Tests\Support\FakeUser;
use Traq\Tests\Support\InspectsResponses;

class AuthMiddlewareTest extends TestCase
{
    use InspectsResponses;

    protected function setUp(): void
    {
        Request::$attributes = [
            'current_user' => new FakeUser(),
            'project' => new Project(['id' => 3], false),
            'loggedin' => true,
        ];

        // Rejections without an Accept header would try to render a real
        // error view, which needs the full app booted; JSON keeps it unit-level.
        Request::$headers = ['ACCEPT' => 'application/json'];
    }

    private function runMiddleware(AuthMiddleware $middleware): array
    {
        $called = false;

        $response = $middleware->run(function () use (&$called) {
            $called = true;

            return new Response('next', Response::HTTP_OK);
        });

        return [$called, $response];
    }

    public function testLoggedInIsRequiredWhenRequested(): void
    {
        Request::$attributes['loggedin'] = false;

        [$called, $response] = $this->runMiddleware(new AuthMiddleware(loggedIn: true));

        $this->assertFalse($called);
        $this->assertSame(403, $this->statusOf($response));
    }

    public function testLoggedInRequirementIsSatisfied(): void
    {
        Request::$attributes['loggedin'] = true;

        [$called] = $this->runMiddleware(new AuthMiddleware(loggedIn: true));

        $this->assertTrue($called);
    }

    public function testAdminIsRequiredButUserIsNotAdmin(): void
    {
        Request::$attributes['current_user'] = new FakeUser(isAdmin: false);

        [$called] = $this->runMiddleware(new AuthMiddleware(admin: true));

        $this->assertFalse($called);
    }

    public function testAdminRequirementIsSatisfied(): void
    {
        Request::$attributes['current_user'] = new FakeUser(isAdmin: true);

        [$called] = $this->runMiddleware(new AuthMiddleware(admin: true));

        $this->assertTrue($called);
    }

    public function testRequireAllPermissionsPassesWhenAllGranted(): void
    {
        Request::$attributes['current_user'] = new FakeUser(allowed: ['tickets.view', 'tickets.edit']);

        [$called] = $this->runMiddleware(new AuthMiddleware(permissions: ['tickets.view', 'tickets.edit'], requireAll: true));

        $this->assertTrue($called);
    }

    public function testRequireAllPermissionsFailsWhenOneIsMissing(): void
    {
        Request::$attributes['current_user'] = new FakeUser(allowed: ['tickets.view']);

        [$called] = $this->runMiddleware(new AuthMiddleware(permissions: ['tickets.view', 'tickets.edit'], requireAll: true));

        $this->assertFalse($called);
    }

    public function testRequireAnyPermissionPassesWithOneGranted(): void
    {
        Request::$attributes['current_user'] = new FakeUser(allowed: ['tickets.edit']);

        [$called] = $this->runMiddleware(new AuthMiddleware(permissions: ['tickets.view', 'tickets.edit'], requireAll: false));

        $this->assertTrue($called);
    }

    public function testRequireAnyPermissionFailsWhenNoneGranted(): void
    {
        Request::$attributes['current_user'] = new FakeUser(allowed: []);

        [$called, $response] = $this->runMiddleware(new AuthMiddleware(permissions: ['tickets.view', 'tickets.edit'], requireAll: false));

        $this->assertFalse($called);
        $this->assertSame(403, $this->statusOf($response));
    }

    public function testPermissionIsCheckedAgainstTheCurrentProject(): void
    {
        // Granted on project 3, but the request is for project 5.
        Request::$attributes['current_user'] = new FakeUser(allowed: ['tickets.view'], projectId: 3);
        Request::$attributes['project'] = new Project(['id' => 5], false);

        [$called] = $this->runMiddleware(new AuthMiddleware(permissions: ['tickets.view']));

        $this->assertFalse($called);
    }

    public function testNoPermissionsRequiredPassesThrough(): void
    {
        [$called] = $this->runMiddleware(new AuthMiddleware());

        $this->assertTrue($called);
    }
}
