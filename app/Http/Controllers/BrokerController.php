<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Rules\Password;

class BrokerController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'broker_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'unique:brokers,username', 'max:100'],
            'password' => ['required', 'string', new Password],

        ]);

        $broker = Broker::create([
            'broker_name' => $request->broker_name,
            'username' => $request->username,
            'password' => Hash::make($request->password),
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
