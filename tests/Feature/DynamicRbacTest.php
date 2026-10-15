<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_superadmin_bypasses_all_gates_and_permissions(): void
    {
        $superadmin = User::factory()->create([
            'role_id' => Role::idOf(RoleSlug::Superadmin),
        ]);

        $this->assertTrue($superadmin->can('photos.view'));
        $this->assertTrue($superadmin->can('photos.delete'));
        $this->assertTrue($superadmin->can('users.delete'));
        $this->assertTrue($superadmin->can('nonexistent.permission'));
        $this->assertTrue($superadmin->canView('photos'));
        $this->assertTrue($superadmin->canDelete('users'));
        $this->assertTrue($superadmin->canDo('export', 'reports'));
    }

    public function test_creator_has_specific_permissions(): void
    {
        $creator = User::factory()->creator()->create();

        $this->assertTrue($creator->can('photos.view'));
        $this->assertTrue($creator->can('templates.create'));
        $this->assertTrue($creator->canView('photos'));
        $this->assertTrue($creator->canCreate('templates'));

        // Creator tidak boleh menghapus user atau mengelola role
        $this->assertFalse($creator->can('users.delete'));
        $this->assertFalse($creator->canDelete('users'));
        $this->assertFalse($creator->can('roles.update'));
    }

    public function test_regular_user_has_limited_permissions(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::idOf(RoleSlug::User),
        ]);

        $this->assertTrue($user->can('photos.view'));
        $this->assertTrue($user->canRead('photos'));
        $this->assertTrue($user->can('photos.download'));

        $this->assertFalse($user->can('photos.delete'));
        $this->assertFalse($user->canDelete('photos'));
        $this->assertFalse($user->can('templates.create'));
        $this->assertFalse($user->canCreate('templates'));
    }

    public function test_permissions_can_be_dynamically_granted_and_revoked(): void
    {
        $userRole = Role::where('slug', 'user')->first();
        $user = User::factory()->create(['role_id' => $userRole->id]);

        // Awalnya user tidak boleh delete photos
        $this->assertFalse($user->canDelete('photos'));

        // Admin memberikan permission 'photos.delete' ke role user secara dinamis
        $userRole->givePermissionTo('photos.delete');

        // Refresh user instance
        $user->refresh();
        $this->assertTrue($user->canDelete('photos'));

        // Admin mencabut kembali permission
        $userRole->revokePermissionTo('photos.delete');
        $user->refresh();
        $this->assertFalse($user->canDelete('photos'));
    }
}
