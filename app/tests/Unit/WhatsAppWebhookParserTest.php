<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppStatusNormalizer;
use App\Services\WhatsApp\WhatsAppWebhookParser;
use Tests\TestCase;

class WhatsAppWebhookParserTest extends TestCase
{
    private WhatsAppWebhookParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new WhatsAppWebhookParser(new WhatsAppStatusNormalizer);
    }

    public function test_parses_incoming_text_message(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '1234567890',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15555550100',
                            'phone_number_id' => '9876543210',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => 'Juan'],
                            'wa_id' => '34600000000',
                        ]],
                        'messages' => [[
                            'from' => '34600000000',
                            'id' => 'wamid.ABC',
                            'timestamp' => '1700000000',
                            'type' => 'text',
                            'text' => ['body' => 'Quiero 12 cajas'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $result = $this->parser->parse($payload);

        $this->assertCount(1, $result['incoming_messages']);
        $this->assertSame([], $result['status_updates']);

        $message = $result['incoming_messages'][0];
        $this->assertSame('34600000000', $message['from']);
        $this->assertSame('wamid.ABC', $message['id']);
        $this->assertSame('Quiero 12 cajas', $message['body']);
        $this->assertSame('Juan', $message['profile_name']);
        $this->assertNotNull($message['timestamp']);
    }

    public function test_parses_status_updates_with_error(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => ['phone_number_id' => '9876543210'],
                        'statuses' => [[
                            'id' => 'wamid.XYZ',
                            'status' => 'failed',
                            'timestamp' => '1700000100',
                            'recipient_id' => '34600000000',
                            'errors' => [[
                                'code' => 131031,
                                'message' => 'Number not registered',
                            ]],
                        ]],
                    ],
                ]],
            ]],
        ];

        $result = $this->parser->parse($payload);

        $this->assertSame([], $result['incoming_messages']);
        $this->assertCount(1, $result['status_updates']);

        $status = $result['status_updates'][0];
        $this->assertSame('wamid.XYZ', $status['message_id']);
        $this->assertSame('failed', $status['status']);
        $this->assertSame(131031, $status['error_code']);
        $this->assertSame('Number not registered', $status['error_message']);
    }

    public function test_ignores_non_text_messages(): void
    {
        $payload = [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '34600000000',
                            'id' => 'wamid.IMG',
                            'type' => 'image',
                            'image' => ['id' => 'media-1'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $result = $this->parser->parse($payload);

        $this->assertSame([], $result['incoming_messages']);
    }

    public function test_returns_empty_for_unrecognized_payload(): void
    {
        $result = $this->parser->parse(['object' => 'unknown', 'entry' => []]);

        $this->assertSame([], $result['incoming_messages']);
        $this->assertSame([], $result['status_updates']);
        $this->assertArrayHasKey('raw_payload', $result);
    }

    public function test_handles_payload_without_entry(): void
    {
        $result = $this->parser->parse(['foo' => 'bar']);

        $this->assertSame([], $result['incoming_messages']);
        $this->assertSame([], $result['status_updates']);
    }
}
