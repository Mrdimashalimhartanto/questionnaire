<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateBrokerRequest;
use App\Services\BrokerService;
use Throwable;
use Illuminate\Validation\ValidationException;


class BrokerController extends Controller
{
    protected BrokerService $brokerService;

    public function __construct(BrokerService $brokerService)
    {
        $this->brokerService = $brokerService;
    }

    /**
     * Register broker baru.
     * Request: broker_name, email, password, password_confirmation
     */
    public function create(CreateBrokerRequest $request)
    {
        try {
            $broker = $this->brokerService->create($request->validated());

            return response()->json([
                'meta' => [
                    'code' => 201,
                    'status' => 'success',
                    'message' => 'Broker berhasil dibuat',
                ],
                'data' => [
                    'id' => $broker->id,
                    'broker_id' => $broker->broker_id,
                    'broker_name' => $broker->broker_name,
                    'email' => $broker->email,
                    'api_key' => $broker->api_key,
                    'secret_key' => $broker->secret_key,
                    'created_at' => $broker->created_at,
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'error',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan.',
                ],
            ], 500);
        }
    }

    /**
     * List broker (bebas lu mau batasi field yang dikembalikan).
     */
    public function list()
    {
        $brokers = $this->brokerService->list();

        return response()->json([
            'status' => 'success',
            'data' => $brokers,
        ]);
    }
}