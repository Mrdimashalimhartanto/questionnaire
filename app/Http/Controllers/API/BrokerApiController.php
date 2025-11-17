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

    public function brokerCreateTemplate(BrokerCreateTemplateRequest $request, QuestionnaireInstanceService $service)
    {
        try {
            $data = $service->createFromTemplate($request->validated(), $request->broker);

            return response()->json([
                'meta' => [
                    'code' => 201,
                    'status' => 'success',
                    'message' => 'Questionnaire instance berhasil dibuat',
                ],
                'data' => $data,
            ], 201);

        } catch (ValidationException $e) {
            // Validasi dari service (mis. expired_in_days) → 422
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);

        } catch (ModelNotFoundException $e) {
            // Template tidak ditemukan → 404
            return response()->json([
                'meta' => [
                    'code' => 404,
                    'status' => 'fail',
                    'message' => 'Template tidak ditemukan',
                ],
            ], 404);

        } catch (Exception $e) {
            // Bisnis error dari service (duplicate external_id / sudah dijawab / FRONTEND_URL/QNR ID)
            // → 409 Conflict agar tidak dianggap server error
            return response()->json([
                'meta' => [
                    'code' => 409,
                    'status' => 'fail',
                    'message' => $e->getMessage(),
                ],
            ], 409);

        } catch (Throwable $e) {
            // Semua error tak terduga → log + 500 (jangan expose message internal)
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
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan pada server',
                ],
            ], 500);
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

            if ($result['empty']) {
                return response()->json([
                    'code' => 200,
                    'status' => 'success',
                    'message' => $result['message'],
                    'data' => [],
                ], 200);
            }

            // ===== helper: konversi nilai apapun ke STRING JSON =====
            $toJsonString = function ($val): string {
                // normalize arrayable/object -> array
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
                    // sudah string JSON? (diawali { atau [) → biarkan
                    if ($trim !== '' && in_array($trim[0], ['{', '['])) {
                        return $val;
                    }
                    // string biasa → jadikan JSON string valid
                    return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                // tipe lain/null → kosong
                return '';
            };

            // ===== helper: str_ends_with fallback untuk PHP < 8.0 =====
            if (!function_exists('str_ends_with')) {
                function str_ends_with($haystack, $needle)
                {
                    $len = strlen($needle);
                    if ($len === 0)
                        return true;
                    return substr($haystack, -$len) === $needle;
                }
            }

            // ===== helper rekursif: convert semua *_json / kandidat jadi STRING JSON, di semua level =====
            $convertJsonKeysRecursively = function ($data) use (&$convertJsonKeysRecursively, $toJsonString) {
                // normalisasi awal
                if ($data instanceof \Illuminate\Contracts\Support\Arrayable) {
                    $data = $data->toArray();
                } elseif (is_object($data)) {
                    $data = method_exists($data, 'toArray') ? $data->toArray() : (array) $data;
                }

                if (!is_array($data)) {
                    return $data; // scalar → kembalikan apa adanya
                }

                $out = [];
                foreach ($data as $k => $v) {
                    // jika key kandidat JSON → paksa STRING JSON
                    if (
                        is_string($k) && (
                            $k === 'questionnaire_json'
                            || $k === 'answers_json'
                            || $k === 'survey_answer'
                            || str_ends_with($k, '_json')
                        )
                    ) {
                        $out[$k] = $toJsonString($v);
                    } else {
                        // lanjutkan rekursi ke bawah
                        $out[$k] = $convertJsonKeysRecursively($v);
                    }
                }
                return $out;
            };

            // ===== normalisasi & konversi seluruh struktur data dari service =====
            $raw = $result['data'] ?? [];
            $data = $convertJsonKeysRecursively($raw);

            // response standar
            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => 'Daftar questionnaire milik broker berhasil diambil',
                'data' => $data,
            ], 200, [], JSON_UNESCAPED_SLASHES);

        } catch (Throwable $e) {
            Log::error('listByBroker_error', [
                'msg' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }




    public function listbroker()
    {
        return Broker::query()
            ->select(['id', 'broker_id', 'broker_name', 'email', 'created_at'])
            ->orderBy('id', 'asc')
            ->latest('id')
            ->get();
    }
}
