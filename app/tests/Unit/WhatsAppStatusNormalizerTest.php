<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppStatusNormalizer;
use Tests\TestCase;

class WhatsAppStatusNormalizerTest extends TestCase
{
    private WhatsAppStatusNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new WhatsAppStatusNormalizer;
    }

    public function test_normalize_maps_sent_status(): void
    {
        $this->assertSame('sent', $this->normalizer->normalize('sent'));
    }

    public function test_normalize_maps_delivered_status(): void
    {
        $this->assertSame('delivered', $this->normalizer->normalize('delivered'));
    }

    public function test_normalize_maps_read_status(): void
    {
        $this->assertSame('read', $this->normalizer->normalize('read'));
    }

    public function test_normalize_maps_failed_status(): void
    {
        $this->assertSame('failed', $this->normalizer->normalize('failed'));
    }

    public function test_normalize_trims_and_lowercases_input(): void
    {
        $this->assertSame('sent', $this->normalizer->normalize('  SENT  '));
    }

    public function test_normalize_returns_unknown_for_unrecognized_value(): void
    {
        $this->assertSame('unknown', $this->normalizer->normalize('nope'));
    }

    public function test_normalize_returns_unknown_for_empty_string(): void
    {
        $this->assertSame('unknown', $this->normalizer->normalize(''));
    }

    public function test_normalize_returns_unknown_for_null(): void
    {
        $this->assertSame('unknown', $this->normalizer->normalize(null));
    }

    public function test_error_message_for_known_code(): void
    {
        $this->assertSame(
            'Numero de telefono no registrado en WhatsApp.',
            $this->normalizer->errorMessageForCode('131031')
        );
    }

    public function test_error_message_returns_null_for_unknown_code(): void
    {
        $this->assertNull($this->normalizer->errorMessageForCode('999999'));
    }

    public function test_error_message_returns_null_when_code_is_null(): void
    {
        $this->assertNull($this->normalizer->errorMessageForCode(null));
    }

    public function test_allowed_statuses_contains_required_values(): void
    {
        $statuses = $this->normalizer->allowedStatuses();

        foreach (['sent', 'delivered', 'read', 'failed', 'received'] as $status) {
            $this->assertContains($status, $statuses);
        }
    }
}
