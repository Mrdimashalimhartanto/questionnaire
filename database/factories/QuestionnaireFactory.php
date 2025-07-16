<?php

namespace Database\Factories;

use App\Models\Questionnaire;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Questionnaire>
 */
class QuestionnaireFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    protected $model = Questionnaire::class;
    public function definition(): array
    {
        return [
            'questionnaire_id' => 'QTC-' . $this->faker->unique()->numerify('###'),
            'questionnaire_name' => $this->faker->sentence(3),
            'questionnaire_description' => $this->faker->paragraph(),
            'questionnaire_json' => json_encode([
                [],
            ]),
        ];
    }
}
