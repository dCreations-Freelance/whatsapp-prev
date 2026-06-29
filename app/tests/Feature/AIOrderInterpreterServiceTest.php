<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\AI\AiContext;
use App\Services\AI\AIJsonValidator;
use App\Services\AI\AIOrderInterpreterService;
use App\Services\AI\AiResponse;
use App\Services\AI\Contracts\AiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeAiClient;
use Tests\TestCase;

class AIOrderInterpreterServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_interpret_calls_ai_client_and_returns_normalized_payload(): void
    {
        $client = Client::factory()->create([
            'name' => 'Bar Pepe',
            'usual_order' => '10 cajas de coca',
        ]);

        $fake = new FakeAiClient;
        $fake->queueResponse(AiResponse::ok(
            json_encode([
                'intent' => 'confirm_usual_order',
                'confidence' => 0.95,
                'needs_human_review' => false,
                'summary' => 'Cliente confirma',
                'interpreted_order' => null,
                'questions_or_warnings' => [],
            ]),
            [
                'intent' => 'confirm_usual_order',
                'confidence' => 0.95,
                'needs_human_review' => false,
                'summary' => 'Cliente confirma',
                'interpreted_order' => null,
                'questions_or_warnings' => [],
            ],
        ));

        $service = new AIOrderInterpreterService($fake, new AIJsonValidator);
        $result = $service->interpret($client, 'OK');

        $this->assertCount(1, $fake->calls);
        $this->assertSame('Bar Pepe', $fake->calls[0]->client->name);
        $this->assertSame('OK', $fake->calls[0]->incomingMessage);

        $this->assertSame('confirm_usual_order', $result['parsed']['intent']);
        $this->assertSame(0.95, $result['parsed']['confidence']);
        $this->assertFalse($result['parsed']['needs_human_review']);
        $this->assertSame([], $result['warnings']);
    }

    public function test_interpret_falls_back_when_ai_fails(): void
    {
        $client = Client::factory()->create();
        $fake = new FakeAiClient;
        $fake->queueResponse(AiResponse::failure('http_error:500'));

        $service = new AIOrderInterpreterService($fake, new AIJsonValidator);
        $result = $service->interpret($client, 'mensaje');

        $this->assertSame('unclear', $result['parsed']['intent']);
        $this->assertTrue($result['parsed']['needs_human_review']);
        $this->assertContains('ai_unavailable', $result['warnings']);
        $this->assertContains('http_error:500', $result['warnings']);
    }

    public function test_interpret_returns_unclear_when_ai_throws(): void
    {
        $client = Client::factory()->create();
        $fake = new FakeAiClient;
        $fake->throwOnNextCall = new \RuntimeException('timeout');

        $service = new AIOrderInterpreterService($fake, new AIJsonValidator);
        $result = $service->interpret($client, 'algo');

        $this->assertSame('unclear', $result['parsed']['intent']);
        $this->assertContains('ai_unavailable', $result['warnings']);
        $this->assertTrue(
            (bool) array_filter($result['warnings'], fn ($w) => str_contains((string) $w, 'exception')),
            'Expected an exception warning in '.json_encode($result['warnings']),
        );
    }

    public function test_interpret_warns_when_payload_has_invalid_fields(): void
    {
        $client = Client::factory()->create();
        $fake = new FakeAiClient;
        $fake->queueResponse(AiResponse::ok(
            json_encode(['intent' => 'foo', 'confidence' => 2]),
            ['intent' => 'foo', 'confidence' => 2],
        ));

        $service = new AIOrderInterpreterService($fake, new AIJsonValidator);
        $result = $service->interpret($client, 'x');

        $this->assertSame('unclear', $result['parsed']['intent']);
        $this->assertContains('intent_invalido', $result['warnings']);
        $this->assertContains('confidence_fuera_de_rango', $result['warnings']);
    }

    public function test_openai_compatible_client_posts_to_configured_endpoint(): void
    {
        config()->set('services.ai.api_key', 'sk-test');
        config()->set('services.ai.base_url', 'https://api.example.com/v1');
        config()->set('services.ai.model', 'test-model');
        config()->set('services.ai.temperature', 0.1);
        config()->set('services.ai.max_output_tokens', 200);
        config()->set('services.ai.use_response_format', true);
        config()->set('services.ai.timeout', 5);

        Http::fake([
            'api.example.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'intent' => 'confirm_usual_order',
                        'confidence' => 0.9,
                        'needs_human_review' => true,
                        'summary' => 'OK',
                        'interpreted_order' => null,
                        'questions_or_warnings' => [],
                    ])]],
                ],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
            ], 200),
        ]);

        $client = Client::factory()->create();
        $context = new AiContext($client, 'confirmo');
        $response = $this->app->make(AiClient::class)->interpret($context);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/v1/chat/completions')
                && $request->data()['model'] === 'test-model'
                && $request->data()['temperature'] === 0.1
                && $request->data()['max_tokens'] === 200
                && $request->data()['response_format'] === ['type' => 'json_object']
                && $request->header('Authorization') === ['Bearer sk-test'];
        });

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('confirm_usual_order', $response->parsed['intent']);
    }

    public function test_openai_compatible_client_returns_failure_when_no_api_key(): void
    {
        config()->set('services.ai.api_key', '');

        $client = Client::factory()->create();
        $context = new AiContext($client, 'hola');

        $response = $this->app->make(AiClient::class)->interpret($context);

        $this->assertFalse($response->isSuccessful());
        $this->assertStringContainsString('AI_API_KEY', (string) $response->error);
    }

    public function test_openai_compatible_client_handles_markdown_wrapped_json(): void
    {
        config()->set('services.ai.api_key', 'sk-test');

        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => "```json\n".json_encode(['intent' => 'unclear', 'confidence' => 0.1, 'needs_human_review' => true])."\n```"],
                ]],
            ], 200),
        ]);

        $client = Client::factory()->create();
        $context = new AiContext($client, 'hola');

        $response = $this->app->make(AiClient::class)->interpret($context);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('unclear', $response->parsed['intent']);
    }
}
