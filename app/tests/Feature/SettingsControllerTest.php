<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Settings\SettingsService;
use App\Support\Settings\SettingsKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/configuracion')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_forbidden_for_operator(): void
    {
        $this->actingAs($this->operator)->get('/configuracion')->assertForbidden();
    }

    public function test_index_renders_for_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/configuracion')
            ->assertOk()
            ->assertSee('Recordatorios')
            ->assertSee('Mensajeria')
            ->assertSee('IA');
    }

    public function test_update_reminders_persists_values(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/recordatorios', [
            SettingsKeys::REMINDERS_FIRST_HOUR => '08:30',
            SettingsKeys::REMINDERS_SECOND_HOUR => '15:30',
            SettingsKeys::REMINDERS_GAP_HOURS => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => SettingsKeys::REMINDERS_FIRST_HOUR]);
        $this->assertSame('08:30', setting(SettingsKeys::REMINDERS_FIRST_HOUR));
        $this->assertSame('15:30', setting(SettingsKeys::REMINDERS_SECOND_HOUR));
        $this->assertSame(5, (int) setting(SettingsKeys::REMINDERS_GAP_HOURS));
    }

    public function test_update_reminders_validates_format(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/recordatorios', [
            SettingsKeys::REMINDERS_FIRST_HOUR => 'invalid',
            SettingsKeys::REMINDERS_SECOND_HOUR => '15:30',
            SettingsKeys::REMINDERS_GAP_HOURS => 5,
        ])->assertSessionHasErrors(SettingsKeys::REMINDERS_FIRST_HOUR);
    }

    public function test_update_reminders_requires_different_hours(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/recordatorios', [
            SettingsKeys::REMINDERS_FIRST_HOUR => '09:00',
            SettingsKeys::REMINDERS_SECOND_HOUR => '09:00',
            SettingsKeys::REMINDERS_GAP_HOURS => 5,
        ])->assertSessionHasErrors(SettingsKeys::REMINDERS_SECOND_HOUR);
    }

    public function test_update_messaging_persists_non_sensitive_values(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/mensajeria', [
            SettingsKeys::MESSAGING_PROVIDER => 'telegram',
            SettingsKeys::WHATSAPP_PHONE_NUMBER_ID => '1234567890',
            SettingsKeys::WHATSAPP_API_VERSION => 'v21.0',
            SettingsKeys::WHATSAPP_TEMPLATE_FIRST => 'reminder_one',
            SettingsKeys::WHATSAPP_TEMPLATE_SECOND => 'reminder_two',
            SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE => 'es_MX',
            SettingsKeys::TELEGRAM_BOT_TOKEN => 'bot:NEW-TOKEN-VALUE',
        ])->assertRedirect();

        $this->assertSame('telegram', setting(SettingsKeys::MESSAGING_PROVIDER));
        $this->assertSame('1234567890', setting(SettingsKeys::WHATSAPP_PHONE_NUMBER_ID));
        $this->assertSame('v21.0', setting(SettingsKeys::WHATSAPP_API_VERSION));
    }

    public function test_update_messaging_requires_telegram_token_when_telegram_active(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/mensajeria', [
            SettingsKeys::MESSAGING_PROVIDER => 'telegram',
            SettingsKeys::WHATSAPP_API_VERSION => 'v20.0',
            SettingsKeys::WHATSAPP_TEMPLATE_FIRST => 'a',
            SettingsKeys::WHATSAPP_TEMPLATE_SECOND => 'b',
            SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE => 'es_ES',
        ])->assertSessionHasErrors(SettingsKeys::TELEGRAM_BOT_TOKEN);
    }

    public function test_update_messaging_keeps_existing_token_when_blank(): void
    {
        $service = app(SettingsService::class);
        $service->put(SettingsKeys::MESSAGING_PROVIDER, 'telegram');
        $service->put(SettingsKeys::TELEGRAM_BOT_TOKEN, 'existing-token');

        $this->actingAs($this->admin)->patch('/configuracion/mensajeria', [
            SettingsKeys::MESSAGING_PROVIDER => 'telegram',
            SettingsKeys::WHATSAPP_API_VERSION => 'v20.0',
            SettingsKeys::WHATSAPP_TEMPLATE_FIRST => 'a',
            SettingsKeys::WHATSAPP_TEMPLATE_SECOND => 'b',
            SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE => 'es_ES',
            SettingsKeys::TELEGRAM_BOT_TOKEN => '',
        ])->assertRedirect();

        $this->assertSame('existing-token', setting(SettingsKeys::TELEGRAM_BOT_TOKEN));
    }

    public function test_update_ai_persists_values(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/ia', [
            SettingsKeys::AI_PROVIDER => 'openai',
            SettingsKeys::AI_BASE_URL => 'https://api.openai.com/v1',
            SettingsKeys::AI_MODEL => 'gpt-4o-mini',
            SettingsKeys::AI_API_KEY => 'sk-ABCDEFG1234',
            SettingsKeys::AI_CONFIDENCE_THRESHOLD => 0.85,
            SettingsKeys::AI_TIMEOUT => 30,
            SettingsKeys::AI_TEMPERATURE => 0.1,
            SettingsKeys::AI_MAX_OUTPUT_TOKENS => 1000,
            SettingsKeys::AI_HISTORY_SIZE => 3,
            SettingsKeys::AI_USE_RESPONSE_FORMAT => 1,
        ])->assertRedirect();

        $this->assertSame('openai', setting(SettingsKeys::AI_PROVIDER));
        $this->assertSame('https://api.openai.com/v1', setting(SettingsKeys::AI_BASE_URL));
        $this->assertSame(0.85, (float) setting(SettingsKeys::AI_CONFIDENCE_THRESHOLD));
        $this->assertTrue((bool) setting(SettingsKeys::AI_USE_RESPONSE_FORMAT));
    }

    public function test_update_ai_validates_threshold_range(): void
    {
        $this->actingAs($this->admin)->patch('/configuracion/ia', [
            SettingsKeys::AI_PROVIDER => 'openai',
            SettingsKeys::AI_BASE_URL => 'https://api.openai.com/v1',
            SettingsKeys::AI_MODEL => 'gpt-4o-mini',
            SettingsKeys::AI_CONFIDENCE_THRESHOLD => 1.5,
            SettingsKeys::AI_TIMEOUT => 30,
            SettingsKeys::AI_TEMPERATURE => 0.1,
            SettingsKeys::AI_MAX_OUTPUT_TOKENS => 1000,
            SettingsKeys::AI_HISTORY_SIZE => 3,
        ])->assertSessionHasErrors(SettingsKeys::AI_CONFIDENCE_THRESHOLD);
    }

    public function test_operator_cannot_update_settings(): void
    {
        $this->actingAs($this->operator)->patch('/configuracion/recordatorios', [
            SettingsKeys::REMINDERS_FIRST_HOUR => '08:00',
            SettingsKeys::REMINDERS_SECOND_HOUR => '15:00',
            SettingsKeys::REMINDERS_GAP_HOURS => 4,
        ])->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => SettingsKeys::REMINDERS_FIRST_HOUR]);
    }
}
