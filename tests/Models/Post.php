<?php

namespace Itstructure\LaRbac\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Itstructure\LaRbac\Interfaces\RbacModelInterface;

/**
 * Test record model for the record gates (view-record, update-record, delete-record).
 *
 * @property int $author_id
 *
 * @package Itstructure\LaRbac\Tests\Models
 */
class Post extends Model implements RbacModelInterface
{
    /**
     * @var array
     */
    protected $guarded = [];

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @return int
     */
    public function getAuthorIdAttribute(): int
    {
        return (int)$this->attributes['author_id'];
    }
}
