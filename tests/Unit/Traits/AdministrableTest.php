<?php

namespace Itstructure\LaRbac\Tests\Unit\Traits;

use Itstructure\LaRbac\Models\{Permission, Role};
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Unit\Traits
 */
class AdministrableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_has_access_and_in_role(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);

        $this->assertTrue($editor->hasAccess([Permission::UPDATE_RECORD_PERMISSION]));
        $this->assertFalse($editor->hasAccess([Permission::ADMINISTRATE_PERMISSION]));
        $this->assertTrue($editor->inRole(Role::EDITOR_ROLE));
        $this->assertFalse($editor->inRole(Role::ADMIN_ROLE));
    }

    public function test_roles_are_synchronized_on_save(): void
    {
        $user = $this->makeUser('Simple', ['user']);

        $user->roles = Role::whereIn('slug', ['editor', 'manager'])->pluck('id')->toArray();
        $user->save();

        $this->assertSame(['editor', 'manager'], $this->roleSlugs($user));
    }

    public function test_member_key_and_name(): void
    {
        $user = $this->makeUser('John Smith');

        $this->assertEquals($user->id, $user->memberKey);

        $this->app['config']->set('rbac.memberNameAttributeKey', 'name');
        $this->assertSame('John Smith', $user->memberName);

        $this->app['config']->set('rbac.memberNameAttributeKey', 'title_name');
        $this->assertSame('Mr. John Smith', $user->memberName);

        $this->app['config']->set('rbac.memberNameAttributeKey', function ($row) {
            return 'Mr. ' . $row->name;
        });
        $this->assertSame('Mr. John Smith', $user->memberName);
    }

    public function test_can_assign_role(): void
    {
        $admin = $this->makeUser('Admin', ['admin']);
        $editor = $this->makeUser('Editor', ['editor']);
        $adminRole = Role::where('slug', Role::ADMIN_ROLE)->first();
        $userRole = Role::where('slug', Role::USER_ROLE)->first();

        // Admin can assign any role to another user
        $this->assertTrue($admin->canAssignRole($editor, $adminRole));
        // Admin can not take away his only admin role
        $this->assertFalse($admin->canAssignRole($admin, $adminRole));
        // But can change his other roles
        $this->assertTrue($admin->canAssignRole($admin, $userRole));
        // Not admin can not assign roles at all
        $this->assertFalse($editor->canAssignRole($admin, $userRole));
    }
}
