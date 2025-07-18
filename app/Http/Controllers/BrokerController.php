<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateBrokerRequest;
use App\Models\Broker;
use App\Services\BrokerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Rules\Password;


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
