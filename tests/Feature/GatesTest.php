<?php

namespace Itstructure\LaRbac\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Itstructure\LaRbac\Models\Permission;
use Itstructure\LaRbac\Tests\Models\Post;
use Itstructure\LaRbac\Tests\TestCase;

/**
 * @package Itstructure\LaRbac\Tests\Feature
 */
class GatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_administrate_gate(): void
    {
        $this->assertTrue(Gate::forUser($this->makeUser('Admin', ['admin']))->allows(Permission::ADMINISTRATE_PERMISSION));
        $this->assertFalse(Gate::forUser($this->makeUser('Editor', ['editor']))->allows(Permission::ADMINISTRATE_PERMISSION));
    }

    public function test_create_and_publish_gates(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);
        $simple = $this->makeUser('Simple', ['user']);

        $this->assertTrue(Gate::forUser($editor)->allows(Permission::CREATE_RECORD_PERMISSION));
        $this->assertTrue(Gate::forUser($editor)->allows(Permission::PUBLISH_RECORD_PERMISSION));
        $this->assertFalse(Gate::forUser($simple)->allows(Permission::CREATE_RECORD_PERMISSION));
        $this->assertFalse(Gate::forUser($simple)->allows(Permission::PUBLISH_RECORD_PERMISSION));
    }

    /**
     * A user with the permission can do it with any record, also with a record of another author.
     */
    public function test_record_gates_with_permission(): void
    {
        $editor = $this->makeUser('Editor', ['editor']);
        $other = $this->makeUser('Other', ['user']);
        $otherPost = Post::create(['author_id' => $other->id]);

        foreach ([Permission::VIEW_RECORD_PERMISSION, Permission::UPDATE_RECORD_PERMISSION, Permission::DELETE_RECORD_PERMISSION] as $gate) {
            $this->assertTrue(Gate::forUser($editor)->allows($gate, $otherPost), $gate . ' with a record');
            $this->assertTrue(Gate::forUser($editor)->allows($gate), $gate . ' without a record');
        }
    }

    /**
     * A user without the permission can do it only with his own record.
     */
    public function test_record_gates_without_permission(): void
    {
        $simple = $this->makeUser('Simple', ['user']); // has only "view-record"
        $other = $this->makeUser('Other', ['user']);
        $ownPost = Post::create(['author_id' => $simple->id]);
        $otherPost = Post::create(['author_id' => $other->id]);

        foreach ([Permission::UPDATE_RECORD_PERMISSION, Permission::DELETE_RECORD_PERMISSION] as $gate) {
            $this->assertTrue(Gate::forUser($simple)->allows($gate, $ownPost), $gate . ' own record');
            $this->assertFalse(Gate::forUser($simple)->allows($gate, $otherPost), $gate . ' record of another author');
            $this->assertFalse(Gate::forUser($simple)->allows($gate), $gate . ' without a record');
        }

        $this->assertTrue(Gate::forUser($simple)->allows(Permission::VIEW_RECORD_PERMISSION, $otherPost));
    }

    public function test_delete_member_gate(): void
    {
        $admin = $this->makeUser('Admin', ['admin']);
        $other = $this->makeUser('Other', ['user']);

        $this->assertFalse(Gate::forUser($admin)->allows(Permission::DELETE_MEMBER_FLAG, $admin->id));
        $this->assertTrue(Gate::forUser($admin)->allows(Permission::DELETE_MEMBER_FLAG, $other->id));
    }
}
