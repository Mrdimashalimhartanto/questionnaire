<?php

namespace App\Services;

use App\Models\Broker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class BrokerService
{
    public function create(string $brokerName): Broker
    {
        $latest = DB::table('brokers')->count();
        $brokerId = 'BRK-' . str_pad($latest + 1, 5, '0', STR_PAD_LEFT);
        $apiKey = Str::uuid();
        $secretKey = Str::random(40);

        return Broker::create([
            'broker_id' => $brokerId,
            'broker_name' => $brokerName,
            'api_key' => $apiKey,
            'secret_key' => $secretKey,
        ]);
    }

    public function list()
    {
        return Broker::all();
    }
}