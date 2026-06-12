<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'status' => 'pending_review',
            'source' => 'whatsapp',
            'original_message' => fake()->sentence(),
            'ai_summary' => fake()->sentence(),
            'interpreted_order' => ['items' => [['name' => 'Producto demo', 'quantity' => 2]]],
            'final_order' => null,
            'human_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function reviewed(string $status = 'approved'): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'final_order' => fake()->sentence(),
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
        ]);
    }
}
