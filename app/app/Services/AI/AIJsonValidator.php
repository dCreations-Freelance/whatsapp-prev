<?php

namespace App\Services\AI;

class AIJsonValidator
{
    public const VALID_INTENTS = [
        'confirm_usual_order',
        'modify_order',
        'cancel_order',
        'ask_question',
        'unclear',
        'irrelevant',
    ];

    public const VALID_CHANGE_ACTIONS = ['add', 'remove', 'replace', 'keep'];

    public const VALID_BASE_ORDERS = ['usual_order', 'empty', 'free_text'];

    /**
     * Valida y normaliza la salida cruda de la IA.
     *
     * @param  array<string, mixed>|mixed  $payload
     * @return array{normalized: array<string, mixed>, warnings: array<int, string>, valid: bool}
     */
    public function validate(mixed $payload): array
    {
        $warnings = [];
        $normalized = [
            'intent' => 'unclear',
            'confidence' => 0.0,
            'needs_human_review' => true,
            'summary' => null,
            'interpreted_order' => null,
            'questions_or_warnings' => [],
        ];

        if (! is_array($payload)) {
            return [
                'normalized' => $normalized,
                'warnings' => ['payload_no_es_array'],
                'valid' => false,
            ];
        }

        $intent = $payload['intent'] ?? null;
        if (is_string($intent) && in_array($intent, self::VALID_INTENTS, true)) {
            $normalized['intent'] = $intent;
        } else {
            $warnings[] = 'intent_invalido';
        }

        $confidence = $payload['confidence'] ?? null;
        if (is_numeric($confidence)) {
            $value = (float) $confidence;
            if ($value < 0 || $value > 1) {
                $warnings[] = 'confidence_fuera_de_rango';
            } else {
                $normalized['confidence'] = $value;
            }
        } else {
            $warnings[] = 'confidence_no_numerico';
        }

        $needsReview = $payload['needs_human_review'] ?? null;
        if (is_bool($needsReview)) {
            $normalized['needs_human_review'] = $needsReview;
        } else {
            $warnings[] = 'needs_human_review_no_booleano';
        }

        $summary = $payload['summary'] ?? null;
        if ($summary === null || is_string($summary)) {
            $normalized['summary'] = $summary;
        } else {
            $warnings[] = 'summary_tipo_invalido';
        }

        $orderNormalized = $this->normalizeInterpretedOrder($payload['interpreted_order'] ?? null, $warnings);
        if ($orderNormalized !== null) {
            $normalized['interpreted_order'] = $orderNormalized;
        }

        $warningsList = $payload['questions_or_warnings'] ?? [];
        if (is_array($warningsList)) {
            $clean = [];
            foreach ($warningsList as $w) {
                if (is_string($w) && $w !== '') {
                    $clean[] = $w;
                }
            }
            $normalized['questions_or_warnings'] = $clean;
        } else {
            $warnings[] = 'questions_or_warnings_tipo_invalido';
        }

        if ($normalized['intent'] === 'unclear') {
            $normalized['needs_human_review'] = true;
        }

        return [
            'normalized' => $normalized,
            'warnings' => $warnings,
            'valid' => $warnings === [],
        ];
    }

    /**
     * @param  array<string, mixed>|mixed  $order
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>|null
     */
    private function normalizeInterpretedOrder(mixed $order, array &$warnings): ?array
    {
        if ($order === null) {
            return null;
        }

        if (! is_array($order)) {
            $warnings[] = 'interpreted_order_tipo_invalido';

            return null;
        }

        $baseOrder = $order['base_order'] ?? null;
        if (! is_string($baseOrder) || ! in_array($baseOrder, self::VALID_BASE_ORDERS, true)) {
            $warnings[] = 'base_order_invalido';
            $baseOrder = 'usual_order';
        }

        $changes = $order['changes'] ?? [];
        if (! is_array($changes)) {
            $warnings[] = 'changes_tipo_invalido';
            $changes = [];
        }

        $cleanChanges = [];
        foreach ($changes as $change) {
            if (! is_array($change)) {
                $warnings[] = 'change_tipo_invalido';

                continue;
            }

            $action = $change['action'] ?? null;
            if (! is_string($action) || ! in_array($action, self::VALID_CHANGE_ACTIONS, true)) {
                $warnings[] = 'change_action_invalida';

                continue;
            }

            $product = $change['product'] ?? null;
            if (! is_string($product)) {
                $product = '';
            }

            $quantity = $change['quantity'] ?? null;
            if ($quantity !== null && ! is_numeric($quantity)) {
                $warnings[] = 'change_quantity_invalida';
                $quantity = null;
            } else {
                $quantity = $quantity === null ? null : (int) $quantity;
            }

            $unit = $change['unit'] ?? null;
            if ($unit !== null && ! is_string($unit)) {
                $unit = null;
            }

            $cleanChanges[] = [
                'action' => $action,
                'product' => $product,
                'quantity' => $quantity,
                'unit' => $unit,
            ];
        }

        $freeText = $order['free_text'] ?? null;
        if ($freeText !== null && ! is_string($freeText)) {
            $freeText = null;
        }

        return [
            'base_order' => $baseOrder,
            'changes' => $cleanChanges,
            'free_text' => $freeText,
        ];
    }
}
