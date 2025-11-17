<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrokerCreateTemplateRequest;
use App\Models\Broker;
use App\Services\BrokerQuestionnaireService;
use App\Services\BrokerService;
use App\Services\QuestionnaireInstanceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use OpenApi\Annotations as OA;


class BrokerApiController extends Controller
{

    public function brokerCreateTemplate(
        BrokerCreateTemplateRequest $request,
        QuestionnaireInstanceService $service
    ) {
        try {
            // data sudah di-validate di FormRequest
            $payload = $request->validated();

            // biasanya broker di-inject via middleware
            $broker = $request->broker ?? $request->get('broker');

            $data = $service->createFromTemplate($payload, $broker);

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
            // Bisnis error dari service (duplicate external_id / sudah dijawab / dsb)
            // → 409 Conflict
            return ResponseFormatter::customError(
                errorCode: 'QUESTIONNAIRE_INSTANCE_CONFLICT',
                message: $e->getMessage(),
                httpCode: 409,
                data: null,
                errors: null
            );

        } catch (Throwable $e) {
            // Error tak terduga → log + 500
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

            return ResponseFormatter::internalError(
                'Terjadi kesalahan pada server',
                ['exception' => $e->getMessage()]
            );
        }
    }


    public function getAllTemplates(Request $request, BrokerQuestionnaireService $service)
    {
        try {
            // Di injek dari middleware broker.basic / AuhenticateBroker
            $broker = $request->get('broker');

            $data = $service->getAllTemplates($broker);

            // Loggin sukses (opsional)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'broker_get_all_templates',
                oldData: ['broker' => $broker],
                newData: is_array($data) ? $data : (method_exists($data, 'toArray') ? $data->toArray() : $data)
            );

            return ResponseFormatter::success(data: $data, message: 'All broker questionnaire template retrieved successfully.');
        } catch (Exception $e) {

            // Logging error
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'broker_get_all_templates_error',
                oldData: ['broker' => $broker],
                newData: ['error' => $e->getMessage()]
            );

            return ResponseFormatter::internalError('Failed to retrieve broker questionnaire templates', ['exception' => $e->getMessage()]);
        }
    }



    public function listQuestionnaireByBroker(Request $request, BrokerQuestionnaireService $service)
    {
        try {
            $broker = $request->get('broker');

            $result = $service->listQuestionnaireByBroker($broker);

            // Jika kosong → tetap sukses (200)
            if ($result['empty']) {
                return ResponseFormatter::success(
                    data: [],
                    message: $result['message']
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Helper: Convert value → STRING JSON
            |--------------------------------------------------------------------------
            */
            $toJsonString = function ($val): string {
                if ($val instanceof \Illuminate\Contracts\Support\Arrayable) {
                    $val = $val->toArray();
                } elseif (is_object($val) && method_exists($val, 'toArray')) {
                    $val = $val->toArray();
                }

                if (is_array($val) || is_object($val)) {
                    return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                if (is_string($val)) {
                    $trim = ltrim($val);
                    if ($trim !== '' && in_array($trim[0], ['{', '['])) {
                        return $val;
                    }
                    return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                return '';
            };

            /*
            |--------------------------------------------------------------------------
            | Fallback str_ends_with untuk PHP < 8
            |--------------------------------------------------------------------------
            */
            if (!function_exists('str_ends_with')) {
                function str_ends_with($haystack, $needle)
                {
                    $len = strlen($needle);
                    if ($len === 0)
                        return true;
                    return substr($haystack, -$len) === $needle;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Recursive JSON converter untuk semua key *_json
            |--------------------------------------------------------------------------
            */
            $convertJsonKeysRecursively = function ($data) use (&$convertJsonKeysRecursively, $toJsonString) {
                if ($data instanceof \Illuminate\Contracts\Support\Arrayable) {
                    $data = $data->toArray();
                } elseif (is_object($data)) {
                    $data = method_exists($data, 'toArray') ? $data->toArray() : (array) $data;
                }

                if (!is_array($data)) {
                    return $data;
                }

                $out = [];
                foreach ($data as $k => $v) {
                    if (
                        is_string($k) && (
                            $k === 'questionnaire_json' ||
                            $k === 'answers_json' ||
                            $k === 'survey_answer' ||
                            str_ends_with($k, '_json')
                        )
                    ) {
                        $out[$k] = $toJsonString($v);
                    } else {
                        $out[$k] = $convertJsonKeysRecursively($v);
                    }
                }

                return $out;
            };

            /*
            |--------------------------------------------------------------------------
            | Apply converter ke hasil dari service
            |--------------------------------------------------------------------------
            */
            $raw = $result['data'] ?? [];
            $data = $convertJsonKeysRecursively($raw);

            /*
            |--------------------------------------------------------------------------
            | FINAL RESPONSE — pakai ResponseFormatter (consistent dengan health)
            |--------------------------------------------------------------------------
            */
            return ResponseFormatter::success(
                data: $data,
                message: 'Daftar questionnaire milik broker berhasil diambil'
            );

        } catch (Throwable $e) {

            Log::error('listQuestionnaireByBroker_error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return ResponseFormatter::internalError(
                'Terjadi kesalahan pada server',
                ['exception' => $e->getMessage()]
            );
        }
    }




    public function listbroker()
    {
        try {
            $data = Broker::query()
                ->select(['id', 'broker_id', 'broker_name', 'email', 'created_at'])
                ->orderBy('id', 'asc')
                ->get();

            return ResponseFormatter::success(
                data: $data,
                message: 'Daftar broker berhasil diambil'
            );

        } catch (Exception $e) {

            return ResponseFormatter::internalError(
                'Gagal mengambil daftar broker',
                ['exception' => $e->getMessage()]
            );
        }
    }
}
