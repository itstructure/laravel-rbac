<?php

namespace Itstructure\LaRbac\Tests\Unit\Helpers;

use Exception;
use Itstructure\LaRbac\Helpers\Helper;
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Unit\Helpers
 */
class HelperTest extends TestCase
{
    /**
     * Laravel 11+ returns database specific type names: PostgreSQL "int8" / "int4", MySQL "int".
     * Laravel 8 - 10 (doctrine/dbal) returns "bigint" / "integer".
     */
    public function test_normalize_primary_type(): void
    {
        foreach (['bigint' => 'bigint', 'int8' => 'bigint', 'BIGINT' => 'bigint', 'integer' => 'integer', 'int' => 'integer', 'int4' => 'integer'] as $type => $expected) {
            $this->assertSame($expected, Helper::normalizePrimaryType($type), $type);
        }

        $this->assertSame('varchar', Helper::normalizePrimaryType('varchar'));
    }

    public function test_retrieve_column_type(): void
    {
        $connection = $this->app['db']->connection();
        $type = Helper::normalizePrimaryType(Helper::retrieveColumnType($connection, 'users', 'id'));

        // SQLite stores bigIncrements as "integer", the other databases as "bigint"
        $this->assertSame($connection->getDriverName() === 'sqlite' ? 'integer' : 'bigint', $type);
        $this->assertSame('integer', Helper::normalizePrimaryType(Helper::retrieveColumnType($connection, 'posts', 'id')));

        $this->expectException(Exception::class);
        Helper::retrieveColumnType($connection, 'users', 'not_existing_column');
    }

    public function test_check_user_table_primary_type(): void
    {
        Helper::checkUserTablePrimaryType('bigint', 'id', 'users');
        Helper::checkUserTablePrimaryType('integer', 'id', 'users');

        $this->expectException(Exception::class);
        Helper::checkUserTablePrimaryType('varchar', 'id', 'users');
    }

    public function test_check_admin_user_id(): void
    {
        Helper::checkAdminUserId(1);

        $this->expectException(Exception::class);
        Helper::checkAdminUserId(null);
    }
}
