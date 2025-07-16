<?php

namespace Tests\Feature;

use App\Http\Controllers\API\BrokerApiController;
use App\Models\Broker;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrokerListQuestionnairesTest extends TestCase
{
    /**
     * A basic feature test example.
     */

    use RefreshDatabase;

    protected $broker;

    public function setUp(): void
    {
        parent::setUp();

        $this->broker = Broker::factory()->create([
            'api_key' => '6c81b51f1675ca746e4bc2b63ed792d3',
            'secret_key' => '7cf96c545d17e1298f8d18d9592ba4f702afae20a3eb8b30db429a8d8706ee2d',
        ]);
    }

    #[Test]
    public function it_returns_list_of_questionnaires_for_the_broker()
    {
        // ✅ Buat broker dan template
        $broker = Broker::factory()->create();
        $template = Questionnaire::factory()->create([
            'questionnaire_id' => 'TEMPLATE-07457',
            'questionnaire_name' => 'Test Template',
            'questionnaire_json' => json_encode([]),
        ]);

        // ✅ Buat 2 questionnaire_instances milik broker
        QuestionnaireInstance::create([
            'qnr_id' => 'QNR-00001',
            'template_id' => $template->questionnaire_id,
            'broker_id' => $broker->id,
            'questionnaire_name' => 'Questionnaire 1',
            'questionnaire_description' => 'Description 1',
            'questionnaire_json' => json_encode([]),
            'callback_url' => 'https://callback.test',
            'redirect_url' => 'https://redirect.test',
            'phone_number' => '089385382038',
            'is_answered' => false,
            'expired_at' => now()->addDays(7),
        ]);

        QuestionnaireInstance::create([
            'qnr_id' => 'QNR-00002',
            'template_id' => $template->questionnaire_id,
            'broker_id' => $broker->id,
            'questionnaire_name' => 'Questionnaire 2',
            'questionnaire_description' => 'Description 2',
            'questionnaire_json' => json_encode([]),
            'callback_url' => 'https://callback.test',
            'redirect_url' => 'https://redirect.test',
            'phone_number' => '089385382039',
            'is_answered' => false,
            'expired_at' => now()->addDays(7),
        ]);

        // ✅ Inject broker ke controller secara manual
        $this->app['router']->get('http://backend-facinsurance.test/api/v1/broker/questionnaire-broker', function (\Illuminate\Http\Request $request) use ($broker) {
            $request->merge(['broker' => $broker]);
            return app(BrokerApiController::class)->listByBroker($request);
        });

        // ✅ Lakukan request
        $response = $this->getJson('http://backend-facinsurance.test/api/v1/broker/questionnaire-broker', [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $broker->api_key,
            'X-Secret-Key' => $broker->secret_key,
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'broker_id' => $broker->id,
            'broker_name' => $broker->broker_name,
        ]);
        $response->assertJsonCount(2, 'data.questionnaires');
    }


    #[Test]
    public function it_returns_empty_list_if_broker_has_no_questionnaires()
    {
        // Inject broker tanpa instance
        $this->app['router']->get('/api/test/list-empty', function (\Illuminate\Http\Request $request) {
            $request->merge(['broker' => $this->broker]);
            return app(BrokerApiController::class)->listByBroker($request);
        });

        $response = $this->getJson('/api/test/list-empty', [
            'Authorization' => 'Basic ' . base64_encode('lisacantik@testing.com:sukses12'),
            'X-Api-Key' => $this->broker->api_key,
            'X-Secret-Key' => $this->broker->secret_key,
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'message' => 'X-Api-Key & X-Secret-Key sudah sesuai tapi broker ini belum memiliki questionnaire',
            'data' => [],
        ]);
    }
}
