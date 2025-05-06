<?php

namespace Tests\Feature;

use App\Models\Broker;
use App\Models\QuestionnaireInstance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class BrokerQuestionnaireApiTest extends TestCase
{
    use RefreshDatabase;

    protected Broker $broker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $this->broker = Broker::factory()->create([
            'api_key' => 'test-api-key',
            'secret_key' => 'test-secret-key',
        ]);
    }

    /** @test */
    public function broker_can_create_questionnaire()
    {
        $payload = [
            'questionnaire_name' => 'Kesehatan',
            'questionnaire_description' => 'Form kesehatan dasar',
            'questionnaire_json' => [
                ['question_desc' => 'Apakah Anda merokok?', 'question_type' => '1'],
                ['question_desc' => 'Berapa usia Anda?', 'question_type' => '2'],
            ]
        ];

        $response = $this->withHeaders([
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
        ])->postJson('/api/v1/broker/create-questionnaire', $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'message',
            'data' => [
                'questionnaire_id',
                'broker',
                'url'
            ]
        ]);

        $this->assertDatabaseHas('questionnaires', [
            'questionnaire_name' => 'Kesehatan',
            'author' => $this->broker->broker_name,
        ]);
    }

    /** @test */
    // public function broker_can_get_answers()
    // {
    //     $instance = QuestionnaireInstance::create([
    //         'qnr_id' => 'QNR-00001',
    //         'template_id' => 'QTC-00001',
    //         'questionnaire_name' => 'Test Q',
    //         'questionnaire_description' => 'desc',
    //         'questionnaire_json' => [],
    //         'answers_json' => [
    //             ['question_desc' => 'Apakah Anda merokok?', 'answer' => 'Tidak']
    //         ],
    //         'status' => 'answered',
    //         'client_name' => 'Budi',
    //         'broker_id' => $this->broker->broker_id
    //     ]);

    //     $response = $this->withHeaders([
    //         'X-Api-Key' => $this->broker->api_key,
    //         'X-Secret-Key' => $this->broker->secret_key,
    //     ])->getJson("/api/v1/broker/questionnaire/{$instance->qnr_id}/answers");

    //     $response->assertStatus(200);
    //     $response->assertJson([
    //         'qnr_id' => 'QNR-00001',
    //         'status' => 'answered',
    //         'client_name' => 'Budi',
    //         'answers_json' => [
    //             ['question_desc' => 'Apakah Anda merokok?', 'answer' => 'Tidak']
    //         ]
    //     ]);
    // }

    // /** @test */
    // public function invalid_api_key_cannot_access_existing_endpoint()
    // {
    //     // test akses endpoint answers pakai API Key yang salah
    //     $response = $this->withHeaders([
    //         'X-Api-Key' => '8ef1b096f2b2face5f43babe69aa9390',
    //         'X-Secret-Key' => 'd43ad14fbee22ac05881587074d1ccbb858eed620c443970aa15131d06e9d83c',
    //     ])->getJson('/api/v1/broker/questionnaire/QNR-00001/answers');

    //     $response->assertStatus(401);
    //     $response->assertJson(['message' => 'Invalid API credentials']);
    // }
}
