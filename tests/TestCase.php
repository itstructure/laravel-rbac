<?php

namespace Itstructure\LaRbac\Tests;

use Database\Seeders\LaRbacDatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Itstructure\LaRbac\Models\Role;
use Itstructure\LaRbac\RbacServiceProvider;
use Itstructure\LaRbac\Tests\Models\User;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * Base test case.
 *
 * The package supports PHP 7.3+ and Laravel 8+, so the tests must run there too:
 * no syntax newer than PHP 7.3 and only PHPUnit features, which exist in PHPUnit 9.5 ... 12.
 *
 * @package Itstructure\LaRbac\Tests
 */
abstract class TestCase extends OrchestraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->addNamespace('rbactest', __DIR__ . '/views');

        $schema = $this->app['db']->connection()->getSchemaBuilder();

        // A real database server keeps tables between tests, so start from scratch.
        if (getenv('RBAC_TEST_DB')) {
            $schema->dropAllTables();
        }

        // The users table must exist before the package migrations: "user_role" refers to it.
        $schema->create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // GitHub issue #4: "enum" in the users table broke the migration in Laravel 8 - 10 (doctrine/dbal)
            $table->enum('status', ['active', 'blocked'])->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('posts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('author_id');
        });

        Artisan::call('migrate');
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [RbacServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'rbac');

        // By default SQLite in memory. To run all tests on a real server, set environment variables:
        // RBAC_TEST_DB=pgsql (or mysql), RBAC_TEST_DB_HOST, RBAC_TEST_DB_PORT, RBAC_TEST_DB_DATABASE, RBAC_TEST_DB_USERNAME, RBAC_TEST_DB_PASSWORD.
        if (getenv('RBAC_TEST_DB')) {
            $app['config']->set('database.connections.rbac', [
                'driver' => getenv('RBAC_TEST_DB'),
                'host' => getenv('RBAC_TEST_DB_HOST') ?: '127.0.0.1',
                'port' => getenv('RBAC_TEST_DB_PORT') ?: (getenv('RBAC_TEST_DB') === 'pgsql' ? '5432' : '3306'),
                'database' => getenv('RBAC_TEST_DB_DATABASE') ?: 'rbac_test',
                'username' => getenv('RBAC_TEST_DB_USERNAME') ?: 'root',
                'password' => getenv('RBAC_TEST_DB_PASSWORD') ?: '',
                'charset' => getenv('RBAC_TEST_DB') === 'pgsql' ? 'utf8' : 'utf8mb4',
                'collation' => getenv('RBAC_TEST_DB') === 'pgsql' ? null : 'utf8mb4_unicode_ci',
                'prefix' => '',
                'schema' => 'public',
            ]);
        } else {
            $app['config']->set('database.connections.rbac', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        }
        $app['config']->set('rbac.userModelClass', User::class);
        $app['config']->set('rbac.layout', 'rbactest::layout');
        $app['config']->set('rbac.adminUserId', 1);
    }

    /**
     * Fill roles and permissions, as "php artisan rbac:database" does.
     * @return void
     */
    protected function seedRbac(): void
    {
        $this->seed(LaRbacDatabaseSeeder::class);
    }

    /**
     * @param string $name
     * @param array $roleSlugs
     * @return User
     */
    protected function makeUser(string $name, array $roleSlugs = []): User
    {
        $user = User::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
            'password' => 'secret',
        ]);

        if (!empty($roleSlugs)) {
            $user->roles()->attach(Role::whereIn('slug', $roleSlugs)->pluck('id')->toArray());
        }

        return $user->fresh();
    }

    /**
     * @param User $user
     * @return array
     */
    protected function roleSlugs(User $user): array
    {
        $slugs = $user->fresh()->roles()->pluck('slug')->toArray();
        sort($slugs);

        return $slugs;
    }
}
