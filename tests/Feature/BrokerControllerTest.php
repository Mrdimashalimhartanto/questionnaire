<?php

use App\Http\Controllers\BrokerController;
use App\Models\Broker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Http\Request;

class BrokerControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_validation_error_if_broker_name_is_missing()
    {
        $request = Request::create('/fake-url', 'POST', []); // kosong

        $controller = new BrokerController();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $controller->create($request);
    }

    #[Test]
    public function it_creates_a_broker_successfully()
    {
        $request = Request::create('/fake-url', 'POST', [
            'broker_name' => 'Test Broker',
        ]);

        $controller = new BrokerController();

        $response = $controller->create($request);

        $data = $response->getData();

        $this->assertEquals('success', $data->status);
        $this->assertEquals('Test Broker', $data->data->broker_name);
        $this->assertMatchesRegularExpression('/^BRK-\d{5}$/', $data->data->broker_id);

        $this->assertDatabaseHas('brokers', [
            'broker_name' => 'Test Broker',
            'broker_id' => $data->data->broker_id,
        ]);
    }

    #[Test]
    public function it_generates_incremental_broker_ids()
    {
        $controller = new BrokerController();

        // Simulasi pemanggilan create() 3 kali
        $controller->create(Request::create('/fake-url', 'POST', [
            'broker_name' => 'Broker 1',
        ]));

        $controller->create(Request::create('/fake-url', 'POST', [
            'broker_name' => 'Broker 2',
        ]));

        $controller->create(Request::create('/fake-url', 'POST', [
            'broker_name' => 'Broker 3',
        ]));

        // Ambil broker terakhir
        $last = Broker::orderBy('id', 'desc')->first();

        // Hitung jumlah broker di database
        $expectedId = 'BRK-' . str_pad(Broker::count(), 5, '0', STR_PAD_LEFT);

        $this->assertEquals($expectedId, $last->broker_id);
    }

    // Negative Test Laravel - Questionnaire
    #[Test]
    public function it_throws_validation_error_if_broker_name_is_too_short()
    {
        $request = Request::create('/fake-url', 'POST', [
            'broker_name' => 'AB', // < 3 characters
        ]);

        $controller = new BrokerController();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $controller->create($request);
    }
    #[Test]
    public function it_throws_validation_error_if_broker_name_is_not_a_string()
    {
        $request = Request::create('/fake-url', 'POST', [
            'broker_name' => 12345, // integer instead of string
        ]);

        $controller = new BrokerController();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $controller->create($request);
    }
}