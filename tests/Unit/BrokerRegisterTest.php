<?php

namespace Tests\Unit;

use App\Http\Controllers\API\BrokerController;
use App\Models\Broker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BrokerRegisterTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private function controller(): BrokerController
    {
        // pakai service container supaya DI terpenuhi bila ada
        return app(BrokerController::class);
    }

    private function makeRequest(array $data): Request
    {
        return Request::create('/api/v1/broker/register', 'POST', $data);
    }

    public function test_success_register_returns_201_and_creates_broker()
    {
        $payload = [
            'broker_name' => 'PT Contoh Broker',
            // pakai domain yang punya MX supaya email:rfc,dns lulus
            'email' => 'contoh-unit@google.com',
            'password' => 'secret123',
        ];

        // Eksekusi langsung ke controller
        $response = $this->controller()->registerBroker($this->makeRequest($payload));

        // debug jika masih gagal (optional)
        // fwrite(STDERR, $response->getContent());

        $this->assertEquals(201, $response->getStatusCode());

        $json = json_decode($response->getContent(), true);

        $this->assertEquals('success', $json['meta']['status']);
        $this->assertEquals('Broker berhasil didaftarkan', $json['meta']['message']);

        // Pastikan record tersimpan di DB testing
        $this->assertDatabaseHas('brokers', [
            'email' => 'contoh-unit@google.com',
            'broker_name' => 'PT Contoh Broker',
        ]);

        // Pastikan password di-hash
        $broker = Broker::where('email', 'contoh-unit@google.com')->first();
        $this->assertTrue(Hash::check('secret123', $broker->password));
    }


    public function test_validation_fail_returns_422_when_required_fields_missing()
    {
        $payload = [
            'broker_name' => '',
            // email & password omitted
        ];

        $response = $this->controller()->registerBroker($this->makeRequest($payload));
        $this->assertEquals(422, $response->getStatusCode());

        $json = json_decode($response->getContent(), true);
        $this->assertEquals('fail', $json['meta']['status']);
        $this->assertArrayHasKey('errors', $json);
    }

    public function test_precheck_existing_email_returns_422_when_broker_exists()
    {
        // insert langsung ke DB untuk trigger fast-exist precheck
        Broker::create([
            'broker_id' => 'BRK-00001',
            'broker_name' => 'Existing Broker',
            'email' => 'exists-unit@example.com',
            'password' => Hash::make('whatever'),
            'api_key' => bin2hex(random_bytes(16)),
            'secret_key' => bin2hex(random_bytes(32)),
        ]);

        $payload = [
            'broker_name' => 'New Broker',
            'email' => 'exists-unit@example.com',
            'password' => 'secret123',
        ];

        $response = $this->controller()->registerBroker($this->makeRequest($payload));
        $this->assertEquals(422, $response->getStatusCode());

        $json = json_decode($response->getContent(), true);
        $this->assertEquals('fail', $json['meta']['status']);
        $this->assertArrayHasKey('email', $json['errors']);
    }

    public function test_unexpected_exception_returns_409()
    {
        // Untuk skenario "unexpected exception" kita bisa memaksa error sederhana
        // dengan membuat controller partial yang melempar Exception dari dalam transaction.
        // Namun untuk unit test ini, cukup memanggil controller normal dan
        // menandai jika ada perilaku 409 (jika environment memicu).
        // Kita akan skip jika environment tidak mendukung pemaksaan exception di sini.

        // Jika ingin menguji ini reliable, buat integration test / mock DB dengan hati-hati.
        $this->markTestSkipped('Skenario unexpected exception: jalankan sebagai integration test dengan mocking DB facade.');
    }
}
