<?php

namespace Database\Factories;

use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuestionnaireInstance>
 */
class QuestionnaireInstanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    protected $model = QuestionnaireInstance::class;
    public function definition(): array
    {
        return [
            'qnr_id' => 'QNR-' . $this->faker->unique()->numerify('#####'),
            'template_id' => Questionnaire::factory(),
            'broker_id' => null,
            'questionnaire_name' => $this->faker->sentence(4),
            'questionnaire_description' => $this->faker->paragraph(),
            'questionnaire_json' => json_encode([]),
            'callback_url' => $this->faker->url(),
            'redirect_url' => $this->faker->url(),
            'phone_number' => $this->faker->phoneNumber(),
            'is_answered' => false,
            'expired_at' => now()->addDays(7),
        ];
    }
}
