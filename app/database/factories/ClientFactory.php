<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+521'.fake()->numerify('##########'),
            'visit_day' => fake()->randomElement(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']),
            'usual_order' => fake()->optional()->sentence(),
            'notes' => fake()->optional()->sentence(),
            'consent_status' => fake()->randomElement(['pending', 'approved', 'denied']),
            'is_active' => fake()->boolean(80),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['consent_status' => 'approved']);
    }

    public function active(): static
    {
        return $this->state(fn () => ['is_active' => true]);
    }

    public function withConsent(): static
    {
        return $this->state(fn () => ['consent_status' => 'approved', 'is_active' => true]);
    }
}
