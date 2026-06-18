<?php

namespace Tests\Feature;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Services\WhatsApp\WhatsAppService;
use App\Services\WhatsApp\WhatsAppStatusNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.whatsapp.templates.first_reminder', 'first_reminder');
        config()->set('services.whatsapp.templates.second_reminder', 'second_reminder');
        config()->set('services.whatsapp.template_language', 'es_ES');
        config()->set('services.whatsapp.api_version', 'v20.0');
        config()->set('services.whatsapp.api_base_url', 'https://graph.facebook.com');
    }

    private function makeService(): WhatsAppService
    {
        return new WhatsAppService(
            $this->app->make(Factory::class),
            new WhatsAppStatusNormalizer,
        );
    }

    public function test_send_first_reminder_without_credentials_uses_fake_mode(): void
    {
        config()->set('services.whatsapp.access_token', null);
        config()->set('services.whatsapp.phone_number_id', null);

        Http::fake();

        $client = Client::factory()->withConsent()->create([
            'name' => 'Bar Pepe',
            'phone' => '+34611223344',
            'usual_order' => '10 cajas',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('pending_credentials', $message->status);
        $this->assertNull($message->provider_message_id);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'whatsapp',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'pending_credentials',
            'provider_message_id' => null,
        ]);
    }

    public function test_send_first_reminder_with_credentials_posts_template(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'contacts' => [['input' => '34611223344', 'wa_id' => '34611223344']],
                'messages' => [['id' => 'wamid.ABCDE']],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create([
            'name' => 'Bar Pepe',
            'phone' => '+34611223344',
            'usual_order' => '10 cajas',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertSent(function (Request $request) use ($client) {
            if (! str_contains($request->url(), '/v20.0/1234567890/messages')) {
                return false;
            }

            $body = $request->data();

            return $body['messaging_product'] === 'whatsapp'
                && $body['to'] === '34611223344'
                && $body['type'] === 'template'
                && $body['template']['name'] === 'first_reminder'
                && $body['template']['language']['code'] === 'es_ES'
                && $body['template']['components'][0]['parameters'][0]['text'] === $client->name
                && $body['template']['components'][0]['parameters'][1]['text'] === '10 cajas';
        });

        $this->assertSame('sent', $message->status);
        $this->assertSame('wamid.ABCDE', $message->provider_message_id);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'whatsapp',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'sent',
            'provider_message_id' => 'wamid.ABCDE',
        ]);
    }

    public function test_send_records_error_on_api_failure(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => [
                    'message' => 'Number not registered',
                    'code' => 131031,
                ],
            ], 400),
        ]);

        $client = Client::factory()->withConsent()->create([
            'phone' => '+34611223344',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        $this->assertSame('error', $message->status);
        $this->assertNull($message->provider_message_id);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'whatsapp',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'error',
            'error_code' => '131031',
            'error_message' => 'Numero de telefono no registrado en WhatsApp.',
        ]);
    }

    public function test_send_blocked_when_client_has_no_consent(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake();

        $client = Client::factory()->create([
            'consent_status' => 'denied',
            'is_active' => true,
            'phone' => '+34611223344',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('consent_denied', $message->status);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'whatsapp',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'consent_denied',
        ]);
    }

    public function test_send_blocked_when_client_inactive(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake();

        $client = Client::factory()->create([
            'consent_status' => 'approved',
            'is_active' => false,
            'phone' => '+34611223344',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('consent_denied', $message->status);
    }

    public function test_send_second_reminder_uses_second_template(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.SECOND']],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create(['phone' => '+34611223344']);

        $message = $this->makeService()->sendSecondReminder($client);

        Http::assertSent(function (Request $request) {
            return $request->data()['template']['name'] === 'second_reminder';
        });

        $this->assertSame('second_reminder', $message->template_name);
        $this->assertSame('sent', $message->status);
    }

    public function test_failed_api_response_without_message_id_is_recorded_as_error(): void
    {
        config()->set('services.whatsapp.access_token', 'token-abc');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create(['phone' => '+34611223344']);

        $message = $this->makeService()->sendFirstReminder($client);

        $this->assertSame('error', $message->status);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'status' => 'error',
        ]);
    }

    public function test_service_implements_messaging_interface(): void
    {
        $service = $this->makeService();

        $this->assertSame('whatsapp', $service->name());
        $this->assertInstanceOf(MessagingService::class, $service);
    }
}
