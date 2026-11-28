<?php

namespace Itstructure\LaRbac\Tests\Feature\Http;

use Itstructure\LaRbac\Models\Role;
use Itstructure\LaRbac\Tests\Models\User;
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Feature\Http
 */
class UserControllerTest extends TestCase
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

    /**
     * @param array $slugs
     * @return array
     */
    private function roleIds(array $slugs): array
    {
        return Role::whereIn('slug', $slugs)->pluck('id')->toArray();
    }

    public function test_only_admin_has_access(): void
    {
        $this->actingAs($this->makeUser('Editor', ['editor']))->get(route('list_users'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('list_users'))->assertStatus(200);
    }

    public function test_pages_are_rendered(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);

        $this->actingAs($this->admin)->get(route('list_users'))->assertStatus(200)->assertSee('Editor');
        $this->actingAs($this->admin)->get(route('show_user', ['id' => $editor->id]))->assertStatus(200)->assertSee('Editor');
        $this->actingAs($this->admin)->get(route('edit_user', ['id' => $editor->id]))->assertStatus(200)->assertSee('name="roles[]"', false);
    }

    public function test_user_name_is_escaped_in_list(): void
    {
        $this->makeUser('<script>alert(1)</script>');

        $response = $this->actingAs($this->admin)->get(route('list_users'));

        $response->assertStatus(200);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $response->getContent());
    }

    public function test_update_changes_only_roles(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);

        $this->actingAs($this->admin)->post(route('update_user', ['id' => $editor->id]), [
            'roles' => $this->roleIds(['manager']),
            'name' => 'Hacked',
            'email' => 'hacked@example.com',
            'password' => 'hacked',
        ])->assertRedirect(route('show_user', ['id' => $editor->id]));

        $editor = $editor->fresh();
        $this->assertSame(['manager'], $this->roleSlugs($editor));
        $this->assertSame('Editor', $editor->name);
        $this->assertSame('editor@example.com', $editor->email);
        $this->assertSame('secret', $editor->password);
    }

    /**
     * The admin role checkbox is disabled in the form for the admin himself. The server must keep it too.
     */
    public function test_admin_can_not_take_away_his_only_admin_role(): void
    {
        $this->actingAs($this->admin)->post(route('update_user', ['id' => $this->admin->id]), [
            'roles' => $this->roleIds(['user']),
        ]);

        $this->assertSame(['admin', 'user'], $this->roleSlugs($this->admin));
    }

    public function test_update_with_not_existing_role(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);

        $this->actingAs($this->admin)->post(route('update_user', ['id' => $editor->id]), [
            'roles' => [999999],
        ])->assertSessionHasErrors('roles.0');

        $this->assertSame(['editor'], $this->roleSlugs($editor));
    }

    public function test_delete_skips_himself(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);

        $this->actingAs($this->admin)->post(route('delete_user'), [
            'items' => [$this->admin->id, $editor->id],
        ])->assertRedirect(route('list_users'));

        $this->assertNotNull(User::find($this->admin->id));
        $this->assertNull(User::find($editor->id));
    }
}
