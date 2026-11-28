<?php

namespace Itstructure\LaRbac\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Itstructure\LaRbac\Models\Role;
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Feature
 */
class CommandsTest extends TestCase
{
    public function test_database_command_seeds_roles(): void
    {
        Artisan::call('rbac:database', ['--only' => 'seed']);

        $this->assertNotNull(Role::where('slug', Role::ADMIN_ROLE)->first());
    }

    public function test_admin_command_can_be_run_twice(): void
    {
        $this->seedRbac();
        $user = $this->makeUser('Admin');

        foreach ([1, 2] as $run) {
            $this->artisan('rbac:admin')
                ->expectsOutput('Admin role is assigned successfully.')
                ->doesntExpectOutput('Failed!')
                ->assertExitCode(0);
        }

        $this->assertSame(['admin'], $this->roleSlugs($user));
    }
}
