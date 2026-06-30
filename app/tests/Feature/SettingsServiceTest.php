<?php

namespace Tests\Feature;

use App\Services\Settings\SettingsService;
use App\Support\Settings\SettingsKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private SettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->service = app(SettingsService::class);
    }

    public function test_get_falls_back_to_config_when_no_row(): void
    {
        $this->assertSame('whatsapp', $this->service->get(SettingsKeys::MESSAGING_PROVIDER, 'whatsapp'));
    }

    public function test_put_persists_and_flushes_cache(): void
    {
        $this->service->put(SettingsKeys::MESSAGING_PROVIDER, 'telegram');

        $this->assertDatabaseHas('settings', ['key' => SettingsKeys::MESSAGING_PROVIDER]);
        $this->assertSame('telegram', $this->service->get(SettingsKeys::MESSAGING_PROVIDER));
    }

    public function test_put_with_null_removes_row(): void
    {
        $this->service->put(SettingsKeys::MESSAGING_PROVIDER, 'telegram');
        $this->service->put(SettingsKeys::MESSAGING_PROVIDER, null);

        $this->assertDatabaseMissing('settings', ['key' => SettingsKeys::MESSAGING_PROVIDER]);
    }

    public function test_put_many_persists_all(): void
    {
        $this->service->putMany([
            SettingsKeys::REMINDERS_FIRST_HOUR => '08:30',
            SettingsKeys::REMINDERS_SECOND_HOUR => '15:30',
        ]);

        $this->assertSame('08:30', $this->service->get(SettingsKeys::REMINDERS_FIRST_HOUR));
        $this->assertSame('15:30', $this->service->get(SettingsKeys::REMINDERS_SECOND_HOUR));
    }

    public function test_grouped_returns_all_groups_with_overrides(): void
    {
        $this->service->put(SettingsKeys::MESSAGING_PROVIDER, 'telegram');

        $grouped = $this->service->grouped();

        $this->assertArrayHasKey(SettingsKeys::GROUP_REMINDERS, $grouped);
        $this->assertArrayHasKey(SettingsKeys::GROUP_MESSAGING, $grouped);
        $this->assertSame('telegram', $grouped[SettingsKeys::GROUP_MESSAGING][SettingsKeys::MESSAGING_PROVIDER]);
    }

    public function test_helper_returns_value(): void
    {
        $this->service->put(SettingsKeys::REMINDERS_FIRST_HOUR, '07:15');

        $this->assertSame('07:15', setting(SettingsKeys::REMINDERS_FIRST_HOUR));
    }

    public function test_is_sensitive_identifies_token_keys(): void
    {
        $this->assertTrue($this->service->isSensitive(SettingsKeys::WHATSAPP_ACCESS_TOKEN));
        $this->assertTrue($this->service->isSensitive(SettingsKeys::AI_API_KEY));
        $this->assertFalse($this->service->isSensitive(SettingsKeys::MESSAGING_PROVIDER));
    }

    public function test_masked_value_hides_prefix(): void
    {
        $this->service->put(SettingsKeys::WHATSAPP_ACCESS_TOKEN, 'EAAB1234567890XYZ');

        $masked = $this->service->maskedValue(SettingsKeys::WHATSAPP_ACCESS_TOKEN);

        $this->assertStringEndsWith('0XYZ', $masked);
        $this->assertStringNotContainsString('EAAB', $masked);
    }

    public function test_flush_clears_cache(): void
    {
        $this->service->put(SettingsKeys::MESSAGING_PROVIDER, 'telegram');
        $this->service->flush();

        $values = $this->service->all();

        $this->assertSame('telegram', $values->get(SettingsKeys::MESSAGING_PROVIDER));
    }
}
