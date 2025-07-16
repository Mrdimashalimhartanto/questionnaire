<?php

namespace Tests\Feature;

use App\Models\Broker;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrokerCreateTemplateTest extends TestCase
{

    use RefreshDatabase;

    protected $broker;
    protected $template;

    public function setUp(): void
    {
        parent::setUp();

        // ✅ Buat broker dengan api_key dan secret_key
        $this->broker = Broker::factory()->create([
            'api_key' => '6c81b51f1675ca746e4bc2b63ed792d3',
            'secret_key' => '7cf96c545d17e1298f8d18d9592ba4f702afae20a3eb8b30db429a8d8706ee2d',
        ]);

        // ✅ Buat template questionnaire
        $this->template = Questionnaire::factory()->create([
            'questionnaire_id' => 'TEMPLATE123',
            'questionnaire_name' => 'Test Template',
            'questionnaire_json' => json_encode([]),
        ]);
    }

    #[Test]
    public function it_creates_template_successfully_with_valid_data()
    {
        $payload = [
            'external_id' => 'EXTERNAL123',
            'template_id' => $this->template->questionnaire_id,
            'callback_url' => 'https://example.com/callback',
            'redirect_url' => 'https://example.com/redirect',
            'expired_in_days' => 5,
            'phone_number' => '62895346107800',
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(201);
        $response->assertJson([
            'status' => 'success',
            'data' => [
                'external_id' => $payload['external_id'],
                'question_template_code' => $this->template->questionnaire_id,
            ]
        ]);
    }

    #[Test]
    public function it_fails_if_external_id_already_answered()
    {
        QuestionnaireInstance::create([
            'template_id' => $this->template->questionnaire_id,
            'external_id' => 'EXTERNAL123',
            'broker_id' => $this->broker->id,
            'questionnaire_json' => $this->template->questionnaire_json,
            'questionnaire_name' => $this->template->questionnaire_name,
            'questionnaire_description' => $this->template->questionnaire_description,
            'callback_url' => null,
            'redirect_url' => null,
            'phone_number' => '62895346107800',
            'is_answered' => true,
            'expired_at' => now()->addDays(7),
        ]);

        $payload = [
            'external_id' => 'EXTERNAL123',
            'template_id' => $this->template->questionnaire_id,
            'phone_number' => '62895346107800',
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(409);
        $response->assertJsonFragment([
            'status' => 'error',
            'message' => 'External ID ini sudah digunakan dan questionnaire-nya sudah dijawab. Tidak dapat membuat ulang instance.',
        ]);
    }



    public function it_fails_if_external_id_duplicate_but_not_answered()
    {
        // simpan instance yang belum dijawab
        $this->broker->questionnaireInstances()->create([
            'template_id' => $this->template->questionnaire_id,
            'external_id' => 'EXTERNAL123',
            'questionnaire_name' => $this->template->questionnaire_name,
            'questionnaire_description' => $this->template->questionnaire_description,
            'questionnaire_json' => $this->template->questionnaire_json,
            'callback_url' => null,
            'redirect_url' => null,
            'phone_number' => '62895346107800',
            'is_answered' => false,
            'expired_at' => now()->addDays(7),
        ]);

        $payload = [
            'external_id' => 'EXTERNAL123',
            'template_id' => $this->template->questionnaire_id,
            'phone_number' => '62895346107800',
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(409);
        $response->assertJsonFragment([
            'status' => 'error',
            'message' => 'External ID sudah pernah digunakan untuk pembuatan questionnaire.',
        ]);
    }

    #[Test]
    public function it_fails_if_expired_in_days_is_out_of_range()
    {
        $payload = [
            'external_id' => 'EXPIREDCASE',
            'template_id' => $this->template->questionnaire_id,
            'expired_in_days' => 999,
            'phone_number' => '62895346107800',
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(422); // Laravel validation error
        $response->assertJsonValidationErrors(['expired_in_days']);
    }

    #[Test]
    public function it_fails_if_callback_url_is_invalid()
    {
        $payload = [
            'external_id' => 'URLINVALID',
            'template_id' => $this->template->questionnaire_id,
            'callback_url' => 'not-a-valid-url',
            'phone_number' => '081234567890',
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['callback_url']);
    }

    #[Test]
    public function it_fails_if_phone_number_is_too_short()
    {
        $payload = [
            'external_id' => 'PHONESHORT',
            'template_id' => $this->template->questionnaire_id,
            'phone_number' => '0812', // terlalu pendek
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone_number']);
    }

    #[Test]
    public function it_fails_if_template_id_does_not_exist()
    {
        $payload = [
            'external_id' => 'EXTERNAL_INVALID_TEMPLATE',
            'template_id' => 'TID-TIDAK-ADA',
            'phone_number' => '62895346107800',
            'callback_url' => 'https://valid-url.com',
            'redirect_url' => 'https://valid-url.com',
            'expired_in_days' => 5,
        ];

        $headers = [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ];

        $response = $this->postJson('http://backend-facinsurance.test/api/v1/questionnaire/create', $payload, $headers);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['template_id']);
    }
}
