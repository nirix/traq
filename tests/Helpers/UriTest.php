<?php

namespace Traq\Tests\Helpers;

use Avalon\Http\Router;
use PHPUnit\Framework\TestCase;

class UriTest extends TestCase
{
    // ---- mkSlug() / create_slug() ----

    public function testLowercasesAndHyphenatesSpaces(): void
    {
        $this->assertSame('hello-world', mkSlug('Hello World'));
    }

    public function testStripsCharactersOutsideTheAllowedSet(): void
    {
        $this->assertSame('foobar', mkSlug('foo!@#$%^&*()bar'));
    }

    public function testKeepsHyphensUnderscoresAndDots(): void
    {
        $this->assertSame('foo-bar_baz.qux', mkSlug('foo-bar_baz.qux'));
    }

    public function testSpacesBecomeLeadingAndTrailingHyphens(): void
    {
        // Spaces turn into hyphens before trim() ever runs, so surrounding
        // spaces survive as surrounding hyphens rather than being trimmed away.
        $this->assertSame('-bug-', mkSlug(' bug '));
    }

    public function testOtherWhitespaceIsStrippedEntirely(): void
    {
        $this->assertSame('bug', mkSlug("\tbug\n"));
    }

    public function testCreateSlugDelegatesToMkSlug(): void
    {
        $this->assertSame(mkSlug('Some Value'), create_slug('Some Value'));
    }

    public function testCreateSlugCastsToString(): void
    {
        $this->assertSame('123', create_slug(123));
    }

    // ---- route() ----

    public function testRouteSubstitutesNamedParameters(): void
    {
        $name = 'uri_test_' . __LINE__;
        Router::register($name, '/projects/(?P<project>[\w-]+)/tickets/(?P<id>\d+)', ['Dummy', 'show']);

        $this->assertSame(
            '/projects/traq/tickets/42',
            route($name, ['project' => 'traq', 'id' => 42])
        );
    }

    public function testRouteWithNoPlaceholdersIsReturnedUnchanged(): void
    {
        $name = 'uri_test_' . __LINE__;
        Router::register($name, '/dashboard', ['Dummy', 'index']);

        $this->assertSame('/dashboard', route($name));
    }

    public function testUnsuppliedPlaceholdersAreLeftAsIs(): void
    {
        $name = 'uri_test_' . __LINE__;
        Router::register($name, '/projects/(?P<project>[\w-]+)/tickets/(?P<id>\d+)', ['Dummy', 'show']);

        $this->assertSame(
            '/projects/traq/tickets/(?P<id>\d+)',
            route($name, ['project' => 'traq'])
        );
    }
}
