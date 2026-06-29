<?php

namespace Tests\Feature;

use App\Actions\InterpretIncomingMessageAction;
use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Message;
use App\Models\Order;
use App\Services\AI\AiResponse;
use App\Services\AI\Contracts\AiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeAiClient;
use Tests\TestCase;

class InterpretIncomingMessageActionTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiClient $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
    }

    public function test_creates_order_for_confirm_usual_order(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'Confirmo, gracias');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('confirm_usual_order', 0.95)),
            $this->validPayload('confirm_usual_order', 0.95),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNotNull($order);
        $this->assertSame('pending_review', $order->status);
        $this->assertSame($client->id, $order->client_id);
        $this->assertSame(1, AIInterpretation::query()->where('client_id', $client->id)->count());
        $this->assertSame($order->id, $order->aiInterpretations()->latest('id')->first()->order_id);
    }

    public function test_creates_order_for_modify_order(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'Quiero 2 cajas mas');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('modify_order', 0.8)),
            $this->validPayload('modify_order', 0.8),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNotNull($order);
        $this->assertDatabaseHas('ai_interpretations', [
            'client_id' => $client->id,
            'intent' => 'modify_order',
        ]);
    }

    public function test_creates_order_for_cancel_order(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'Cancela');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('cancel_order', 0.9)),
            $this->validPayload('cancel_order', 0.9),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNotNull($order);
        $this->assertSame('pending_review', $order->status);
    }

    public function test_does_not_create_order_for_ask_question(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'Teneis gluten?');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('ask_question', 0.9)),
            $this->validPayload('ask_question', 0.9),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNull($order);
        $this->assertSame(0, Order::query()->where('client_id', $client->id)->count());
        $this->assertDatabaseHas('ai_interpretations', [
            'client_id' => $client->id,
            'intent' => 'ask_question',
        ]);
    }

    public function test_does_not_create_order_for_irrelevant(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'Hola buen dia!');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('irrelevant', 0.9)),
            $this->validPayload('irrelevant', 0.9),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNull($order);
    }

    public function test_does_not_create_order_for_unclear(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'asdf');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('unclear', 0.1)),
            $this->validPayload('unclear', 0.1),
        ));

        $order = $this->action()->execute($client, $message);

        $this->assertNull($order);
        $this->assertDatabaseHas('ai_interpretations', [
            'client_id' => $client->id,
            'intent' => 'unclear',
            'needs_human_review' => true,
        ]);
    }

    public function test_persists_raw_response_and_warnings_when_ai_fails(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'x');

        $this->ai->queueResponse(AiResponse::failure('http_error:500'));

        $order = $this->action()->execute($client, $message);

        $this->assertNull($order);
        $interpretation = AIInterpretation::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertSame('unclear', $interpretation->intent);
        $this->assertNull($interpretation->raw_response);
        $this->assertContains('ai_unavailable', $interpretation->warnings);
        $this->assertContains('http_error:500', $interpretation->warnings);
    }

    public function test_persists_raw_response_when_ai_returns_json(): void
    {
        $client = Client::factory()->create();
        $message = $this->makeIncomingMessage($client, 'OK');

        $rawContent = json_encode($this->validPayload('confirm_usual_order', 0.9));
        $this->ai->queueResponse(AiResponse::ok(
            $rawContent,
            $this->validPayload('confirm_usual_order', 0.9),
        ));

        $this->action()->execute($client, $message);

        $interpretation = AIInterpretation::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertNotNull($interpretation->raw_response);
        $this->assertSame($rawContent, $interpretation->raw_response['raw_content']);
    }

    public function test_loads_history_into_interpreter(): void
    {
        $client = Client::factory()->create();
        Message::factory()->incoming()->create([
            'client_id' => $client->id,
            'body' => 'Mensaje previo del cliente',
            'received_at' => Carbon::now()->subMinutes(5),
        ]);
        Message::factory()->outgoing()->create([
            'client_id' => $client->id,
            'body' => 'Recordatorio anterior',
            'sent_at' => Carbon::now()->subMinutes(10),
        ]);

        $message = $this->makeIncomingMessage($client, 'Confirmo');

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->validPayload('confirm_usual_order', 0.9)),
            $this->validPayload('confirm_usual_order', 0.9),
        ));

        $this->action()->execute($client, $message);

        $this->assertCount(1, $this->ai->calls);
        $history = $this->ai->calls[0]->history;
        $this->assertNotEmpty($history);
    }

    private function makeIncomingMessage(Client $client, string $body): Message
    {
        return Message::factory()->incoming()->create([
            'client_id' => $client->id,
            'body' => $body,
            'received_at' => Carbon::now(),
        ]);
    }

    private function validPayload(string $intent, float $confidence): array
    {
        return [
            'intent' => $intent,
            'confidence' => $confidence,
            'needs_human_review' => $intent === 'unclear',
            'summary' => 'Resumen',
            'interpreted_order' => [
                'base_order' => 'usual_order',
                'changes' => [],
                'free_text' => null,
            ],
            'questions_or_warnings' => [],
        ];
    }

    private function action(): InterpretIncomingMessageAction
    {
        return $this->app->make(InterpretIncomingMessageAction::class);
    }
}
