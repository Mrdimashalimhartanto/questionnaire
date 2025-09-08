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
use Illuminate\Validation\ValidationException;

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

        } catch (ValidationException $e) {
            // kalau validasi gagal → balas 422
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);

        } catch (\Throwable $e) {
            // semua error lain → log + balas 500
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
}
