<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use Illuminate\Http\Request;

class BrokerController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'broker_name' => 'required|string|max:255'
        ]);

        $broker = Broker::create([
            'broker_name' => $request->broker_name
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Broker berhasil dibuat',
            'data' => $broker
        ]);
    }


    public function list()
    {
        return response()->json([
            'status' => 'success',
            'data' => Broker::all()
        ]);
    }
}
