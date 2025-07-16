<?php

namespace Database\Factories;

use App\Models\Broker;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Broker>
 */
class BrokerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

     protected $model = Broker::class;
    public function definition(): array
    {
        return [
            'broker_id' => 'BRK-' . fake()->unique()->numerify('#####'),
            'broker_name' => fake()->company(),
            'api_key' => Str::random(32),
            'secret_key' => hash('sha256', Str::random(32)),
        ];
    }
}
