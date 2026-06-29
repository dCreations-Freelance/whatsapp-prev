<?php

namespace Tests\Feature;

use App\Services\AI\AIJsonValidator;
use Tests\TestCase;

class AIJsonValidatorTest extends TestCase
{
    private AIJsonValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new AIJsonValidator;
    }

    public function test_valid_payload_returns_no_warnings(): void
    {
        $result = $this->validator->validate([
            'intent' => 'modify_order',
            'confidence' => 0.85,
            'needs_human_review' => true,
            'summary' => 'Cliente anade 2 cajas',
            'interpreted_order' => [
                'base_order' => 'usual_order',
                'changes' => [
                    ['action' => 'add', 'product' => 'cajas', 'quantity' => 2, 'unit' => 'caja'],
                ],
                'free_text' => null,
            ],
            'questions_or_warnings' => [],
        ]);

        $this->assertTrue($result['valid']);
        $this->assertSame([], $result['warnings']);
        $this->assertSame('modify_order', $result['normalized']['intent']);
        $this->assertSame(0.85, $result['normalized']['confidence']);
    }

    public function test_invalid_intent_marks_unclear_and_warns(): void
    {
        $result = $this->validator->validate([
            'intent' => 'inventar_producto',
            'confidence' => 0.5,
            'needs_human_review' => false,
        ]);

        $this->assertContains('intent_invalido', $result['warnings']);
        $this->assertSame('unclear', $result['normalized']['intent']);
        $this->assertTrue($result['normalized']['needs_human_review']);
    }

    public function test_confidence_out_of_range_warns(): void
    {
        $result = $this->validator->validate([
            'intent' => 'confirm_usual_order',
            'confidence' => 1.5,
            'needs_human_review' => true,
        ]);

        $this->assertContains('confidence_fuera_de_rango', $result['warnings']);
        $this->assertSame(0.0, $result['normalized']['confidence']);
    }

    public function test_non_numeric_confidence_warns(): void
    {
        $result = $this->validator->validate([
            'intent' => 'confirm_usual_order',
            'confidence' => 'high',
            'needs_human_review' => true,
        ]);

        $this->assertContains('confidence_no_numerico', $result['warnings']);
    }

    public function test_needs_human_review_wrong_type_warns(): void
    {
        $result = $this->validator->validate([
            'intent' => 'confirm_usual_order',
            'confidence' => 0.9,
            'needs_human_review' => 'yes',
        ]);

        $this->assertContains('needs_human_review_no_booleano', $result['warnings']);
        $this->assertTrue($result['normalized']['needs_human_review']);
    }

    public function test_non_array_payload_returns_payload_warning(): void
    {
        $result = $this->validator->validate('not an array');

        $this->assertFalse($result['valid']);
        $this->assertSame(['payload_no_es_array'], $result['warnings']);
        $this->assertSame('unclear', $result['normalized']['intent']);
    }

    public function test_change_with_invalid_action_is_skipped(): void
    {
        $result = $this->validator->validate([
            'intent' => 'modify_order',
            'confidence' => 0.7,
            'needs_human_review' => true,
            'interpreted_order' => [
                'base_order' => 'usual_order',
                'changes' => [
                    ['action' => 'magic', 'product' => 'cajas', 'quantity' => 1],
                    ['action' => 'add', 'product' => 'agua', 'quantity' => 2, 'unit' => 'caja'],
                ],
            ],
        ]);

        $this->assertContains('change_action_invalida', $result['warnings']);
        $changes = $result['normalized']['interpreted_order']['changes'];
        $this->assertCount(1, $changes);
        $this->assertSame('add', $changes[0]['action']);
    }

    public function test_invalid_base_order_falls_back_to_usual(): void
    {
        $result = $this->validator->validate([
            'intent' => 'modify_order',
            'confidence' => 0.7,
            'needs_human_review' => true,
            'interpreted_order' => [
                'base_order' => 'inventado',
                'changes' => [],
            ],
        ]);

        $this->assertContains('base_order_invalido', $result['warnings']);
        $this->assertSame('usual_order', $result['normalized']['interpreted_order']['base_order']);
    }

    public function test_unclear_intent_forces_human_review(): void
    {
        $result = $this->validator->validate([
            'intent' => 'unclear',
            'confidence' => 0.2,
            'needs_human_review' => false,
        ]);

        $this->assertTrue($result['normalized']['needs_human_review']);
    }

    public function test_empty_payload_uses_safe_defaults(): void
    {
        $result = $this->validator->validate([]);

        $this->assertSame('unclear', $result['normalized']['intent']);
        $this->assertSame(0.0, $result['normalized']['confidence']);
        $this->assertTrue($result['normalized']['needs_human_review']);
        $this->assertNull($result['normalized']['interpreted_order']);
    }
}
