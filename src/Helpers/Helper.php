<?php

namespace Itstructure\LaRbac\Helpers;

use Exception;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Auth\User as ParentUser;
use Itstructure\LaRbac\Interfaces\RbacUserInterface;

/**
 * Class Helper
 *
 * @package Itstructure\LaRbac\Helpers
 *
 * @author Andrey Girnik <girnikandrey@gmail.com>
 */
class Helper
{
    /**
     * Check user model for be implemented by RbacUserInterface and extended of parent Auth User model.
     * @param string|null $userModelClass
     * @throws Exception
     */
    public static function checkUserModel(?string $userModelClass = null)
    {
        if (empty($userModelClass)) {
            throw new Exception('User Model class is not defined in "rbac" config file.');
        }

        static::checkUserModelInterface($userModelClass, RbacUserInterface::class);

        static::checkUserModelParent($userModelClass, ParentUser::class);
    }

    /**
     * Check user model for be implemented by RbacUserInterface.
     * @param string $userModelClass
     * @param string $interfaceClass
     * @throws Exception
     */
    public static function checkUserModelInterface(string $userModelClass, string $interfaceClass): void
    {
        $userModelInterfaces = class_implements($userModelClass);

        if (!isset($userModelInterfaces[$interfaceClass])) {
            throw new Exception('User Model class must be implemented from "'.$interfaceClass.'".');
        }
    }

    /**
     * Check user model for instance of parent Auth User model.
     * @param string $userModelClass
     * @param string $parentClass
     * @throws Exception
     */
    public static function checkUserModelParent(string $userModelClass, string $parentClass): void
    {
        $userModelParents = class_parents($userModelClass);

        if (!isset($userModelParents[$parentClass])) {
            throw new Exception('User Model class should be extended from "'.$parentClass.'".');
        }
    }

    /**
     * Check a primary key type of a User model.
     * @param ParentUser $userModelObject
     * @throws Exception
     */
    public static function checkUserModelKeyType(ParentUser $userModelObject): void
    {
        if (!in_array($userModelObject->getKeyType(), ['int', 'integer'])) {
            throw new Exception('User Model keyType must be type of "int".');
        }
    }

    /**
     * Get a column type name by a plain SQL query to the database schema.
     * Without Schema::getColumnType(), because in Laravel 8 - 10 it needs doctrine/dbal package,
     * and doctrine/dbal fails, if the table has a column of type unknown for it (for example "enum" in MySQL).
     * @param Connection $connection
     * @param string $table
     * @param string $column
     * @throws Exception
     * @return string
     */
    public static function retrieveColumnType(Connection $connection, string $table, string $column): string
    {
        $table = $connection->getTablePrefix() . $table;
        $row = null;

        switch ($connection->getDriverName()) {
            case 'sqlite':
                foreach ($connection->select('pragma table_info(' . $connection->getQueryGrammar()->wrap($table) . ')') as $info) {
                    if (strtolower($info->name) === strtolower($column)) {
                        return strtolower($info->type);
                    }
                }
                break;

            case 'mysql':
            case 'mariadb':
                $row = $connection->selectOne(
                    'select data_type from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?',
                    [$table, $column]
                );
                break;

            case 'pgsql':
                $row = $connection->selectOne(
                    'select data_type from information_schema.columns where table_schema = current_schema() and table_name = ? and column_name = ?',
                    [$table, $column]
                );
                break;

            case 'sqlsrv':
                $row = $connection->selectOne(
                    'select data_type from information_schema.columns where table_name = ? and column_name = ?',
                    [$table, $column]
                );
                break;

            default:
                return strtolower($connection->getSchemaBuilder()->getColumnType($table, $column));
        }

        if (empty($row)) {
            throw new Exception('Column "' . $column . '" is not found in "' . $table . '" table.');
        }

        $row = (array)$row;

        return strtolower((string)($row['data_type'] ?? $row['DATA_TYPE'] ?? reset($row)));
    }

    /**
     * Bring a column type name to "bigint" or "integer".
     * Laravel 8 - 10 (doctrine/dbal) returns "bigint" / "integer",
     * Laravel 11+ returns database specific names: PostgreSQL "int8" / "int4", MySQL "int".
     * @param string $type
     * @return string
     */
    public static function normalizePrimaryType(string $type): string
    {
        $type = strtolower($type);

        if (in_array($type, ['bigint', 'int8'])) {
            return 'bigint';
        }

        if (in_array($type, ['integer', 'int', 'int4'])) {
            return 'integer';
        }

        return $type;
    }

    /**
     * Check a primary key type of a users table.
     * @param string $userTablePrimaryType
     * @param string $userModelKeyName
     * @param string $userModelTable
     * @throws Exception
     */
    public static function checkUserTablePrimaryType(string $userTablePrimaryType, string $userModelKeyName, string $userModelTable): void
    {
        if (!in_array($userTablePrimaryType, ['bigint', 'integer'])) {
            throw new Exception('Primary key "'.$userModelKeyName.'" in "'.$userModelTable.'" table must be type of "bigint" or "integer"');
        }
    }

    /**
     * Check for correct defining of an Admin user ID value at the beginning package installation.
     * @param int|null $adminUserId
     * @throws Exception
     */
    public static function checkAdminUserId(?int $adminUserId = null): void
    {
        if (empty($adminUserId) || !is_int($adminUserId)) {
            throw new Exception('Identifier of a desired Admin user is not defined in "rbac" config file.');
        }
    }

    /**
     * Retrieve user model entity.
     * @param string $userModelClass
     * @param int $adminUserId
     * @return mixed
     * @throws Exception
     */
    public static function retrieveUserModel(string $userModelClass, int $adminUserId)
    {
        return call_user_func([
            $userModelClass,
            'findOrFail',
        ], $adminUserId);
    }
}
