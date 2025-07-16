<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Rules\Password;

/**
 * @OA\SecurityScheme(
 *     securityScheme="basicAuth",
 *     type="http",
 *     scheme="basic"
 * )
 */
class BrokerController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/broker/create-broker",
     *     summary="Register broker baru",
     *     description="Endpoint untuk mendaftarkan broker baru menggunakan Basic Auth.",
     *     tags={"Broker"},
     *     security={{"basicAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"broker_name", "email", "password"},
     *             @OA\Property(property="broker_name", type="string", example="PT Broker Indonesia"),
     *             @OA\Property(property="email", type="string", format="email", example="testing@testing.com"),
     *             @OA\Property(property="password", type="string", format="password", example="StrongPass123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Broker berhasil dibuat",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Broker berhasil dibuat"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="broker_name", type="string", example="PT Broker Indonesia"),
     *                 @OA\Property(property="email", type="string", example="testing@testing.com")
     *             )
     *         )
     *     )
     * )
     */
    public function create(Request $request)
    {
        $request->validate([
            'broker_name' => ['required', 'string', 'max:255', 'min:3'],
        ]);

        // Generate broker_id (e.g., BRK-00001)
        $latest = DB::table('brokers')->count();
        $brokerId = 'BRK-' . str_pad($latest + 1, 5, '0', STR_PAD_LEFT);

        $apiKey = Str::uuid();
        $secretKey = Str::random(40);

        $broker = Broker::create([
            'broker_id' => $brokerId,
            'broker_name' => $request->broker_name,
            'api_key' => $apiKey,
            'secret_key' => $secretKey,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Broker berhasil dibuat',
            'data' => [
                'broker_id' => $broker->broker_id,
                'broker_name' => $broker->broker_name,
                'api_key' => $broker->api_key,
                'secret_key' => $broker->secret_key,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/broker/list",
     *     summary="Ambil semua broker",
     *     description="Endpoint untuk mengambil semua data broker. Memerlukan Basic Auth.",
     *     tags={"Broker"},
     *     security={{"basicAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List broker",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="broker_name", type="string", example="PT Broker Indonesia"),
     *                     @OA\Property(property="email", type="string", example="testing@testing.com")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function list()
    {
        return response()->json([
            'status' => 'success',
            'data' => Broker::all()
        ]);
    }


    // public function login(Request $request)
    // {
    //     // ✅ Validasi form
    //     $validator = Validator::make($request->all(), [
    //         'email' => ['required', 'email'],
    //         'password' => ['required'],
    //     ]);

    //     // ❌ Jika validasi gagal
    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Validasi gagal',
    //             'errors' => $validator->errors(),
    //         ], 422);
    //     }

    //     // ✅ Cek email & password
    //     $broker = Broker::where('email', $request->email)->first();

    //     if (!$broker || !Hash::check($request->password, $broker->password)) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Email atau password salah',
    //         ], 401);
    //     }

    //     // ✅ Login berhasil
    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'Login berhasil',
    //         'broker' => [
    //             'id' => $broker->id,
    //             'broker_name' => $broker->broker_name,
    //             'email' => $broker->email,
    //             'api_key' => $broker->api_key,
    //             'secret_key' => $broker->secret_key,
    //         ]
    //     ]);
    // }
}
