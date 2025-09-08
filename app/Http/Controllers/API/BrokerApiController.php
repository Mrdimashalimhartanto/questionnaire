<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrokerCreateTemplateRequest;
use App\Services\BrokerQuestionnaireService;
use App\Services\BrokerService;
use App\Services\QuestionnaireInstanceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class BrokerApiController extends Controller
{

    public function brokerCreateTemplate(BrokerCreateTemplateRequest $request, QuestionnaireInstanceService $service)
    {
        try {
            $data = $service->createFromTemplate($request->validated(), $request->broker);

            return response()->json([
                'code' => 201,
                'status' => 'success',
                'data' => $data,
            ], 201);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'create_from_template_error',
                oldData: null,
                newData: ['error' => $e->getMessage()]
            );

            Log::error('CREATE_TEMPLATE_FAILED', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }


    public function getAllTemplates(Request $request, BrokerQuestionnaireService $service)
    {
        $broker = $request->get('broker');

        $data = $service->getAllTemplates($broker);

        return ResponseFormatter::success($data, 'All broker questionnaire templates retrieved');
    }


    public function listByBroker(Request $request, BrokerQuestionnaireService $service)
    {
        $broker = $request->get('broker');

        $result = $service->listByBroker($broker);

        if ($result['empty']) {
            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => $result['message'],
                'data' => [],
            ], 200);
        }

        return ResponseFormatter::success(
            data: $result['data'],
            message: 'Daftar questionnaire milik broker berhasil diambil'
        );
    }

    /**
     * POST /api/v1/broker/register
     * Body: broker_name, email, password
     * - Tanpa password_confirmation
     * - Validasi email unik
     */
    public function registerBroker(Request $request, BrokerService $brokerService)
    {
        // Validasi request (email unik)
        $validated = $request->validate([
            'broker_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc,dns', 'max:191', 'unique:brokers,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
        ]);

        try {
            // Normalisasi sederhana
            $payload = [
                'broker_name' => trim($validated['broker_name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
            ];

            // Delegasikan ke service lo (generate broker_id, api_key, secret_key, hash password, dsb)
            $broker = $brokerService->create($payload);

            // Response sukses (201)
            return response()->json([
                'meta' => [
                    'code' => 201,
                    'status' => 'success',
                    'message' => 'Broker berhasil didaftarkan',
                ],
                'data' => [
                    'id' => $broker->id,
                    'broker_id' => $broker->broker_id,
                    'broker_name' => $broker->broker_name,
                    'email' => $broker->email,
                    'api_key' => $broker->api_key,
                    'secret_key' => $broker->secret_key,
                ],
            ], 201);

        } catch (QueryException $e) {
            // Guard untuk race condition duplicate key di level DB
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json([
                    'meta' => [
                        'code' => 422,
                        'status' => 'fail',
                        'message' => 'Email sudah terdaftar.',
                    ],
                    'errors' => [
                        'email' => ['The email has already been taken.'],
                    ],
                ], 422);
            }

            // Log + response error umum
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'broker_register_error',
                oldData: null,
                newData: ['error' => $e->getMessage()]
            );
            Log::error('BROKER_REGISTER_FAILED', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan saat mendaftarkan broker.',
                ],
            ], 500);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'broker_register_error',
                oldData: null,
                newData: ['error' => $e->getMessage()]
            );
            Log::error('BROKER_REGISTER_FAILED', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

}
