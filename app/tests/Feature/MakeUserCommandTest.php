<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_user_with_all_args(): void
    {
        $this->artisan('make:user', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            '--password' => '12345678',
            '--role' => 'operator',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    public function test_command_creates_admin_user(): void
    {
        $this->artisan('make:user', [
            'name' => 'Admin User',
            'email' => 'admin2@example.com',
            '--password' => '12345678',
            '--role' => 'admin',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'admin2@example.com',
            'role' => 'admin',
        ]);
    }

    public function test_command_creates_inactive_user(): void
    {
        $this->artisan('make:user', [
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            '--password' => '12345678',
            '--role' => 'operator',
            '--inactive' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'inactive@example.com',
            'is_active' => false,
        ]);
    }

    public function test_command_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->artisan('make:user', [
            'name' => 'Another',
            'email' => 'existing@example.com',
            '--password' => '12345678',
            '--role' => 'operator',
        ])->assertFailed();
    }

    public function test_command_fails_with_invalid_role(): void
    {
        $this->artisan('make:user', [
            'name' => 'Test',
            'email' => 'test@test.com',
            '--password' => '12345678',
            '--role' => 'superadmin',
        ])->assertFailed();
    }

    public function test_command_fails_with_short_password(): void
    {
        $this->artisan('make:user', [
            'name' => 'Test',
            'email' => 'test@test.com',
            '--password' => '123',
            '--role' => 'operator',
        ])->assertFailed();
    }
}
