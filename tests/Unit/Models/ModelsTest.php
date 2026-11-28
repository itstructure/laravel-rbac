<?php

namespace Itstructure\LaRbac\Tests\Unit\Models;

use Itstructure\LaRbac\Models\{Permission, Role};
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Unit\Models
 */
class ModelsTest extends TestCase
{
    public function test_permission_name_and_slug(): void
    {
        $permission = Permission::create(['name' => 'Edit Comments', 'description' => 'Edit comments']);

        $this->assertSame('edit comments', $permission->name);
        $this->assertSame('edit-comments', $permission->slug);
    }

    public function test_role_slug_permissions_and_access(): void
    {
        $edit = Permission::create(['name' => 'edit comments', 'description' => 'Edit comments']);
        $remove = Permission::create(['name' => 'remove comments', 'description' => 'Remove comments']);

        $role = Role::create(['name' => 'Comment Moderator', 'description' => 'Moderator', 'permissions' => [$edit->id]]);

        $this->assertSame('comment-moderator', $role->slug);
        $this->assertTrue($role->hasAccess(['edit-comments']));
        $this->assertFalse($role->hasAccess(['remove-comments']));

        $role->fill(['permissions' => [$remove->id]])->save();

        $this->assertFalse($role->fresh()->hasAccess(['edit-comments']));
        $this->assertTrue($role->fresh()->hasAccess(['remove-comments']));
    }
}
