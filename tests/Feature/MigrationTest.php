<?php

namespace Itstructure\LaRbac\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Itstructure\LaRbac\Models\{Permission, Role};
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Feature
 */
class MigrationTest extends TestCase
{
    public function test_package_tables_are_created(): void
    {
        foreach (['roles', 'permissions', 'user_role', 'role_permission'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_seeders_create_roles_and_permissions(): void
    {
        $this->seedRbac();

        $this->assertSame(6, Permission::count());
        $this->assertSame(['admin', 'editor', 'manager', 'user'], Role::orderBy('slug')->pluck('slug')->toArray());
        $this->assertSame(6, Role::where('slug', Role::ADMIN_ROLE)->first()->permissions()->count());
    }
}
