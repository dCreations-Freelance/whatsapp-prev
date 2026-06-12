<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LogViewerTest extends TestCase
{
    use RefreshDatabase;

    private string $logPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logPath = storage_path('logs/laravel.log');

        File::ensureDirectoryExists(dirname($this->logPath));
        File::put($this->logPath, implode(PHP_EOL, [
            '[2026-06-10 10:00:00] local.INFO: Importacion completada {"rows":12}',
            '[2026-06-10 10:01:00] local.ERROR: WhatsApp fallo al enviar plantilla {"client_id":4}',
            '[2026-06-10 10:02:00] local.WARNING: IA devolvio baja confianza {"confidence":0.42}',
        ]).PHP_EOL);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/registros')
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_operator_users_can_not_view_logs(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
        ]);

        $this->actingAs($operator)->get('/registros')
            ->assertForbidden();
    }

    public function test_admin_users_can_view_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/registros')
            ->assertOk()
            ->assertSee('Logs')
            ->assertSee('WhatsApp fallo al enviar plantilla')
            ->assertSee('Importacion completada');
    }

    public function test_admin_users_can_filter_logs_by_level_and_search(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/registros?level=error&search=WhatsApp')
            ->assertOk()
            ->assertSee('WhatsApp fallo al enviar plantilla')
            ->assertDontSee('Importacion completada')
            ->assertDontSee('IA devolvio baja confianza');
    }
}
