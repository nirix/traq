<?php

namespace Traq\Tests\Models;

use PHPUnit\Framework\TestCase;
use Traq\Locale;
use Traq\Models\ProjectRole;

class ProjectRoleTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['locale'] = new Locale();
    }

    public function testBlankNameIsInvalid(): void
    {
        $role = new ProjectRole(['project_id' => 3], false);

        $this->assertFalse($role->is_valid());
        $this->assertArrayHasKey('name', $role->errors);
    }

    public function testEmptyStringNameIsInvalid(): void
    {
        $role = new ProjectRole(['name' => '', 'project_id' => 3], false);

        $this->assertFalse($role->is_valid());
        $this->assertArrayHasKey('name', $role->errors);
    }

    public function testNameIsAccepted(): void
    {
        $role = new ProjectRole(['name' => 'Developer', 'project_id' => 3], false);

        $this->assertTrue($role->is_valid());
        $this->assertSame([], $role->errors);
    }
}
