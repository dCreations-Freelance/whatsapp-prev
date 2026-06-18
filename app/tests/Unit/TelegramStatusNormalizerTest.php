<?php

namespace Tests\Unit;

use App\Services\Telegram\TelegramStatusNormalizer;
use Tests\TestCase;

class TelegramStatusNormalizerTest extends TestCase
{
    private TelegramStatusNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new TelegramStatusNormalizer;
    }

    public function test_normalize_returns_known_status_unchanged(): void
    {
        $this->assertSame('sent', $this->normalizer->normalize('sent'));
        $this->assertSame('delivered', $this->normalizer->normalize('delivered'));
        $this->assertSame('received', $this->normalizer->normalize('received'));
        $this->assertSame('error', $this->normalizer->normalize('error'));
    }

    public function test_normalize_returns_unknown_for_unrecognized_value(): void
    {
        $this->assertSame('unknown', $this->normalizer->normalize('nope'));
    }

    public function test_normalize_returns_unknown_for_null_or_empty(): void
    {
        $this->assertSame('unknown', $this->normalizer->normalize(null));
        $this->assertSame('unknown', $this->normalizer->normalize(''));
    }

    public function test_error_message_for_known_code(): void
    {
        $this->assertSame(
            'El bot no puede enviar mensajes a este chat (bloqueado o sin iniciar).',
            $this->normalizer->errorMessageForCode(403)
        );
    }

    public function test_error_message_returns_description_for_unknown_code(): void
    {
        $this->assertSame(
            'Chat not found',
            $this->normalizer->errorMessageForCode(999, 'Chat not found')
        );
    }

    public function test_error_message_returns_null_when_no_code_and_no_description(): void
    {
        $this->assertNull($this->normalizer->errorMessageForCode(null, null));
    }

    public function test_allowed_statuses_includes_required_values(): void
    {
        $statuses = $this->normalizer->allowedStatuses();

        foreach (['sent', 'received', 'error', 'pending_credentials', 'consent_denied', 'missing_chat_id'] as $status) {
            $this->assertContains($status, $statuses);
        }
    }
}
