<?php

namespace Database\Factories;

use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class AIInterpretationFactory extends Factory
{
    protected $model = AIInterpretation::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'client_id' => Client::factory(),
            'input_context' => ['usual_order' => 'Pedido habitual demo'],
            'input_text' => fake()->sentence(),
            'output_json' => ['intent' => 'modify_order'],
            'intent' => 'modify_order',
            'confidence' => 0.850,
            'needs_human_review' => true,
            'warnings' => [],
        ];
    }
}
