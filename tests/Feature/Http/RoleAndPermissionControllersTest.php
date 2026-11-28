<?php

namespace Itstructure\LaRbac\Tests\Feature\Http;

use Itstructure\LaRbac\Models\{Permission, Role};
use Itstructure\LaRbac\Tests\Models\User;
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Feature\Http
 */
class RoleAndPermissionControllersTest extends TestCase
{
    /**
     * @var User
     */
    private $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
        $this->admin = $this->makeUser('Admin', ['admin']);
    }

    public function test_role_pages(): void
    {
        $role = Role::where('slug', Role::EDITOR_ROLE)->first();

        $this->actingAs($this->admin)->get(route('list_roles'))->assertStatus(200)->assertSee('Editor');
        $this->actingAs($this->admin)->get(route('show_role', ['id' => $role->id]))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('create_role'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('edit_role', ['role' => $role->id]))->assertStatus(200);
    }

    public function test_role_store_update_delete(): void
    {
        $viewId = Permission::where('slug', Permission::VIEW_RECORD_PERMISSION)->value('id');
        $createId = Permission::where('slug', Permission::CREATE_RECORD_PERMISSION)->value('id');

        $this->actingAs($this->admin)->post(route('store_role'), [
            'name' => 'Reader',
            'description' => 'Only reads',
            'permissions' => [$viewId],
        ])->assertRedirect(route('list_roles'));

        $role = Role::where('slug', 'reader')->firstOrFail();
        $this->assertTrue($role->hasAccess([Permission::VIEW_RECORD_PERMISSION]));

        $this->actingAs($this->admin)->post(route('update_role', ['role' => $role->id]), [
            'name' => 'Reader',
            'description' => 'Reads and creates',
            'permissions' => [$viewId, $createId],
        ])->assertRedirect(route('show_role', ['id' => $role->id]));

        $this->assertTrue($role->fresh()->hasAccess([Permission::CREATE_RECORD_PERMISSION]));

        $this->actingAs($this->admin)->post(route('delete_role'), ['items' => [$role->id]])->assertRedirect(route('list_roles'));
        $this->assertNull(Role::find($role->id));
    }

    public function test_role_update_checks_unique_values_except_itself(): void
    {
        $editor = Role::where('slug', Role::EDITOR_ROLE)->first();
        $manager = Role::where('slug', Role::MANAGER_ROLE)->first();
        $permissionIds = $editor->permissions()->pluck('permissions.id')->toArray();

        // The same name and description as the role already has: allowed
        $this->actingAs($this->admin)->post(route('update_role', ['role' => $editor->id]), [
            'name' => $editor->name,
            'description' => $editor->description,
            'permissions' => $permissionIds,
        ])->assertSessionHasNoErrors();

        // The description of another role: not allowed
        $this->actingAs($this->admin)->post(route('update_role', ['role' => $editor->id]), [
            'name' => $editor->name,
            'description' => $manager->description,
            'permissions' => $permissionIds,
        ])->assertSessionHasErrors('description');
    }

    public function test_role_with_not_existing_permission(): void
    {
        $this->actingAs($this->admin)->post(route('store_role'), [
            'name' => 'Reader',
            'description' => 'Only reads',
            'permissions' => [999999],
        ])->assertSessionHasErrors('permissions.0');

        $this->assertNull(Role::where('slug', 'reader')->first());
    }

    public function test_permission_store_update_delete(): void
    {
        $this->actingAs($this->admin)->get(route('list_permissions'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('create_permission'))->assertStatus(200);

        $this->actingAs($this->admin)->post(route('store_permission'), [
            'name' => 'Edit comments',
            'description' => 'Permission to edit comments',
        ])->assertRedirect(route('list_permissions'));

        $permission = Permission::where('slug', 'edit-comments')->firstOrFail();

        $this->actingAs($this->admin)->get(route('show_permission', ['id' => $permission->id]))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('edit_permission', ['permission' => $permission->id]))->assertStatus(200);

        $this->actingAs($this->admin)->post(route('update_permission', ['permission' => $permission->id]), [
            'name' => 'Edit all comments',
            'description' => 'Permission to edit all comments',
        ])->assertRedirect(route('show_permission', ['id' => $permission->id]));

        $this->assertSame('edit-all-comments', $permission->fresh()->slug);

        $this->actingAs($this->admin)->post(route('delete_permission'), ['items' => [$permission->id]]);
        $this->assertNull(Permission::find($permission->id));
    }
}
