<?php

namespace Itstructure\LaRbac\Tests\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Itstructure\LaRbac\Interfaces\RbacUserInterface;
use Itstructure\LaRbac\Traits\Administrable;

/**
 * Test user model, made as described in README.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 *
 * @package Itstructure\LaRbac\Tests\Models
 */
class User extends Authenticatable implements RbacUserInterface
{
    use Administrable;

    /**
     * @var string
     */
    protected $table = 'users';

    /**
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'roles',
    ];

    /**
     * Accessor example for "memberNameAttributeKey" => "title_name".
     * @return string
     */
    public function getTitleNameAttribute(): string
    {
        return 'Mr. ' . $this->name;
    }
}
