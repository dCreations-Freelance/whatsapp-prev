<?php

namespace Tests\Unit;

use App\Services\Telegram\TelegramWebhookParser;
use Tests\TestCase;

class TelegramWebhookParserTest extends TestCase
{
    private TelegramWebhookParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new TelegramWebhookParser;
    }

    public function test_parses_incoming_text_message(): void
    {
        $payload = [
            'update_id' => 12345,
            'message' => [
                'message_id' => 100,
                'from' => [
                    'id' => 555111222,
                    'first_name' => 'Juan',
                    'username' => 'juanp',
                ],
                'chat' => [
                    'id' => 555111222,
                    'type' => 'private',
                ],
                'date' => 1700000000,
                'text' => 'Quiero 12 cajas',
            ],
        ];

        $result = $this->parser->parse($payload);

        $this->assertCount(1, $result['incoming_messages']);
        $message = $result['incoming_messages'][0];
        $this->assertSame('555111222', $message['from']);
        $this->assertSame('555111222', $message['chat_id']);
        $this->assertSame('100', $message['id']);
        $this->assertSame('Quiero 12 cajas', $message['body']);
        $this->assertSame('Juan', $message['profile_name']);
        $this->assertNotNull($message['timestamp']);
    }

    public function test_parses_message_starting_with_slash(): void
    {
        $payload = [
            'update_id' => 1,
            'message' => [
                'message_id' => 5,
                'from' => ['id' => 100, 'first_name' => 'A'],
                'chat' => ['id' => 100, 'type' => 'private'],
                'date' => 1700000000,
                'text' => '/start codigo123',
            ],
        ];

        $result = $this->parser->parse($payload);

        $this->assertCount(1, $result['incoming_messages']);
        $this->assertSame('/start codigo123', $result['incoming_messages'][0]['body']);
    }

    public function test_ignores_photo_message(): void
    {
        $payload = [
            'update_id' => 1,
            'message' => [
                'message_id' => 5,
                'from' => ['id' => 100, 'first_name' => 'A'],
                'chat' => ['id' => 100, 'type' => 'private'],
                'date' => 1700000000,
                'photo' => [['file_id' => 'abc', 'width' => 100, 'height' => 100]],
            ],
        ];

        $result = $this->parser->parse($payload);

        $this->assertCount(0, $result['incoming_messages']);
    }

    public function test_handles_edited_message(): void
    {
        $payload = [
            'update_id' => 1,
            'edited_message' => [
                'message_id' => 7,
                'from' => ['id' => 200, 'first_name' => 'B'],
                'chat' => ['id' => 200, 'type' => 'private'],
                'date' => 1700000050,
                'text' => 'Texto editado',
            ],
        ];

        $result = $this->parser->parse($payload);

        $this->assertCount(1, $result['incoming_messages']);
        $this->assertSame('Texto editado', $result['incoming_messages'][0]['body']);
    }

    public function test_returns_empty_for_payload_without_message(): void
    {
        $result = $this->parser->parse(['update_id' => 1]);

        $this->assertCount(0, $result['incoming_messages']);
        $this->assertArrayHasKey('raw_payload', $result);
    }

    public function test_falls_back_to_username_when_no_first_name(): void
    {
        $payload = [
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 1, 'username' => 'no_name_user'],
                'chat' => ['id' => 1, 'type' => 'private'],
                'date' => 1700000000,
                'text' => 'Hi',
            ],
        ];

        $result = $this->parser->parse($payload);

        $this->assertSame('no_name_user', $result['incoming_messages'][0]['profile_name']);
    }
}
