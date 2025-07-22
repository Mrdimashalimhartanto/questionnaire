<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateBrokerRequest;
use App\Services\BrokerService;


class BrokerController extends Controller
{

    protected BrokerService $brokerService;

    public function __construct(BrokerService $brokerService)
    {
        $this->brokerService = $brokerService;
    }

    public function create(CreateBrokerRequest $request)
    {
        $broker = $this->brokerService->create($request->broker_name);

        return response()->json([
            'status' => 'success',
            'message' => 'Broker has been created successfully',
            'data' => [
                'broker_id' => $broker->broker_id,
                'broker_name' => $broker->broker_name,
                'api_key' => $broker->api_key,
                'secret_key' => $broker->secret_key,
            ],
        ]);
    }

    public function list()
    {
        $brokers = $this->brokerService->list();

        return response()->json([
            'status' => 'success',
            'data' => $brokers,
        ]);
    }
}
