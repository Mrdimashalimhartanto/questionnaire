<?php

namespace Tests\Feature;

use App\Models\Broker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class StoreQuestionnaireByBrokerTest extends TestCase
{

    use RefreshDatabase, WithFaker;

    /**
     * A basic feature test example.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Optional: create table jika belum
        $this->artisan('migrate');
    }

    /** @test */
    public function broker_can_create_questionnaire_with_valid_data()
    {
        // ✅ Arrange: Buat broker
        $broker = Broker::factory()->create([
            'api_key' => 'test-api-key',
            'secret_key' => 'test-secret-key',
        ]);

        $payload = [
            'questionnaire_name' => 'Test Questionnaire',
            'questionnaire_description' => 'Testing unit test',
            'questionnaire_json' => [
                [
                    'question_desc' => 'Apakah Anda merokok?',
                    'question_type' => '1'
                ],
                [
                    'question_desc' => 'Berapa usia Anda?',
                    'question_type' => '2'
                ]
            ]
        ];

        // ✅ Act: Kirim request
        $response = $this->withHeaders([
            'X-Api-Key' => $broker->api_key,
            'X-Secret-Key' => $broker->secret_key,
        ])->postJson('/api/v1/broker/create-questionnaire', $payload);

        // ✅ Assert
        $response->assertStatus(201);
        $response->assertJsonStructure([
            'message',
            'data' => [
                'questionnaire_id',
                'broker',
                'url',
            ]
        ]);

        $this->assertDatabaseHas('questionnaires', [
            'questionnaire_name' => 'Test Questionnaire',
            'author' => $broker->broker_name,
        ]);
    }

    /** @test */
    public function broker_gets_validation_error_with_invalid_json()
    {
        $broker = Broker::factory()->create([
            'api_key' => 'invalid-json-key',
            'secret_key' => 'invalid-json-secret',
        ]);

        $invalidPayload = [
            'questionnaire_name' => 'Invalid JSON',
            'questionnaire_json' => 'INI_BUKAN_ARRAY'
        ];

        $response = $this->withHeaders([
            'X-Api-Key' => $broker->api_key,
            'X-Secret-Key' => $broker->secret_key,
        ])->postJson('/api/v1/broker/create-questionnaire', $invalidPayload);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Invalid questionnaire_json format: Syntax error',
        ]);
    }

    /** @test */
    public function broker_with_invalid_api_key_cannot_create_questionnaire()
    {
        $response = $this->withHeaders([
            'X-Api-Key' => 'wrong-key',
            'X-Secret-Key' => 'wrong-secret',
        ])->postJson('/api/v1/broker/create-questionnaire', []);

        $response->assertStatus(401);
        $response->assertJson([
            'message' => 'Invalid API credentials',
        ]);
    }
}
