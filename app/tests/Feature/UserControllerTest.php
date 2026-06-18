<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/usuarios')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_requires_admin_role(): void
    {
        $this->actingAs($this->operator)->get('/usuarios')->assertForbidden();
    }

    public function test_index_displays_users(): void
    {
        User::factory(3)->create();

        $response = $this->actingAs($this->admin)->get('/usuarios');

        $response->assertOk();
        $response->assertSee($this->admin->name);
    }

    public function test_create_requires_admin_role(): void
    {
        $this->actingAs($this->operator)->get('/usuarios/crear')->assertForbidden();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAs($this->admin)->get('/usuarios/crear')->assertOk();
    }

    public function test_store_creates_user(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'New User',
            'email' => 'new@test.com',
            'password' => '12345678',
            'role' => 'operator',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'new@test.com', 'is_active' => true]);
    }

    public function test_store_requires_admin_role(): void
    {
        $this->actingAs($this->operator)
            ->post('/usuarios', ['name' => 'Test', 'email' => 'test@test.com', 'password' => '12345678', 'role' => 'operator'])
            ->assertForbidden();
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', []);

        $response->assertSessionHasErrors(['name', 'email', 'password', 'role']);
    }

    public function test_store_validates_unique_email(): void
    {
        User::factory()->create(['email' => 'existing@test.com']);

        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Test',
            'email' => 'existing@test.com',
            'password' => '12345678',
            'role' => 'operator',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_store_validates_password_min_length(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => '123',
            'role' => 'operator',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_store_validates_role(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => '12345678',
            'role' => 'superadmin',
        ]);

        $response->assertSessionHasErrors('role');
    }

    public function test_edit_requires_admin_role(): void
    {
        $this->actingAs($this->operator)
            ->get("/usuarios/{$this->admin->id}/editar")
            ->assertForbidden();
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAs($this->admin)
            ->get("/usuarios/{$this->operator->id}/editar")
            ->assertOk();
    }

    public function test_update_modifies_user(): void
    {
        $user = User::factory()->create(['name' => 'Original']);

        $this->actingAs($this->admin)->patch("/usuarios/{$user->id}", [
            'name' => 'Updated',
            'email' => $user->email,
            'role' => 'operator',
        ]);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated']);
    }

    public function test_update_password_optional(): void
    {
        $user = User::factory()->create(['name' => 'Test']);

        $this->actingAs($this->admin)->patch("/usuarios/{$user->id}", [
            'name' => 'Test',
            'email' => $user->email,
            'role' => 'operator',
            'password' => '',
        ]);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Test']);
    }

    public function test_update_requires_admin_role(): void
    {
        $this->actingAs($this->operator)
            ->patch("/usuarios/{$this->admin->id}", ['name' => 'Test', 'email' => $this->admin->email, 'role' => 'operator'])
            ->assertForbidden();
    }

    public function test_destroy_deletes_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->delete("/usuarios/{$user->id}");

        $this->assertModelMissing($user);
    }

    public function test_destroy_requires_admin_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->operator)
            ->delete("/usuarios/{$user->id}")
            ->assertForbidden();
    }

    public function test_destroy_protects_main_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@preventa.test',
            'role' => 'admin',
        ]);

        $this->actingAs($this->admin)->delete("/usuarios/{$admin->id}");

        $this->assertModelExists($admin);
    }

    public function test_toggle_active_changes_status(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)->patch("/usuarios/{$user->id}/alternar-activo");

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
    }

    public function test_toggle_active_protects_main_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@preventa.test',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->patch("/usuarios/{$admin->id}/alternar-activo");

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_toggle_active_requires_admin_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->operator)
            ->patch("/usuarios/{$user->id}/alternar-activo")
            ->assertForbidden();
    }
}
