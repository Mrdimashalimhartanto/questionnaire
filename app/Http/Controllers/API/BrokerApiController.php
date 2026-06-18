<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\API\Concerns\ResolvesAuthenticatedBroker;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrokerCreateTemplateRequest;
use App\Services\BrokerQuestionnaireService;
use App\Services\BrokerService;
use App\Services\QuestionnaireInstanceService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class BrokerApiController extends Controller
{
    use ResolvesAuthenticatedBroker;

    public function __construct(
        private readonly BrokerQuestionnaireService $brokerQuestionnaireService,
        private readonly QuestionnaireInstanceService $questionnaireInstanceService,
        private readonly BrokerService $brokerService,
    ) {}

    /**
     * Buat questionnaire instance dari template (authenticated broker).
     */
    public function brokerCreateTemplate(BrokerCreateTemplateRequest $request): JsonResponse
    {
        try {
            $broker = $this->resolveBroker($request);

            $data = $this->questionnaireInstanceService->createFromTemplate(
                $request->validated(),
                $broker
            );

            return ResponseFormatter::success(
                data: $data,
                message: 'Questionnaire instance berhasil dibuat',
                code: 201
            );
        } catch (ValidationException $e) {
            return ResponseFormatter::validationError(
                errors: $e->errors(),
                message: 'Validasi gagal'
            );
        } catch (ModelNotFoundException $e) {
            return ResponseFormatter::notFound('Template tidak ditemukan');
        } catch (Exception $e) {
            return ResponseFormatter::customError(
                errorCode: 'QUESTIONNAIRE_INSTANCE_CONFLICT',
                message: $e->getMessage(),
                httpCode: 409,
            );
        } catch (Throwable $e) {
            $this->logUnexpectedError('brokerCreateTemplate', $e);

            return ResponseFormatter::internalError(
                'Terjadi kesalahan pada server',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Daftar template questionnaire milik broker.
     */
    public function getAllTemplates(Request $request): JsonResponse
    {
        try {
            $broker = $this->resolveBroker($request);
            $data = $this->brokerQuestionnaireService->getAllTemplates($broker);

            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'broker_get_all_templates',
                oldData: ['broker_id' => $broker->id],
                newData: $data->toArray()
            );

            return ResponseFormatter::success(
                data: $data,
                message: 'Daftar template questionnaire broker berhasil diambil'
            );
        } catch (Throwable $e) {
            $this->logUnexpectedError('getAllTemplates', $e, [
                'broker_id' => $request->user()?->id,
            ]);

            return ResponseFormatter::internalError(
                'Gagal mengambil daftar template questionnaire broker',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Daftar questionnaire instance milik broker yang sedang login.
     */
    public function listQuestionnaireByBroker(Request $request): JsonResponse
    {
        try {
            $broker = $this->resolveBroker($request);
            $result = $this->brokerQuestionnaireService->listQuestionnaireByBrokerForApi($broker);

            if ($result['empty']) {
                return ResponseFormatter::success(
                    data: [],
                    message: $result['message'] ?? 'Broker belum memiliki questionnaire'
                );
            }

            return ResponseFormatter::success(
                data: $result['data'],
                message: 'Daftar questionnaire milik broker berhasil diambil'
            );
        } catch (Throwable $e) {
            $this->logUnexpectedError('listQuestionnaireByBroker', $e, [
                'broker_id' => $request->user()?->id,
            ]);

            return ResponseFormatter::internalError(
                'Terjadi kesalahan pada server',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Daftar broker (public — tanpa kredensial sensitif).
     */
    public function listbroker(): JsonResponse
    {
        try {
            $data = $this->brokerService->list();

            return ResponseFormatter::success(
                data: $data,
                message: 'Daftar broker berhasil diambil'
            );
        } catch (Throwable $e) {
            $this->logUnexpectedError('listbroker', $e);

            return ResponseFormatter::internalError(
                'Gagal mengambil daftar broker',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function logUnexpectedError(string $action, Throwable $e, array $context = []): void
    {
        LogHelper::logQuestionnaireChange(
            questionnaireIdOrCode: null,
            action: "{$action}_error",
            oldData: $context,
            newData: ['error' => $e->getMessage()]
        );

        Log::error(strtoupper($action) . '_FAILED', array_merge($context, [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]));
    }
}
