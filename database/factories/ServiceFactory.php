<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Corte', 'Barba', 'Sobrancelha', 'Pezinho', 'Luzes', 'Progressiva', 'Pigmentação']) . ' ' . fake()->word(),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 15, 120),
            'duration_minutes' => fake()->randomElement([15, 30, 45, 60, 90]),
            'active' => true,
            'business_id' => fn () => \App\Support\Company::id() ?? \App\Models\Business::factory(),
        ];
    }
}
