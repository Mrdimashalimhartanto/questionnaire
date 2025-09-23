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
        $broker = $request->get('broker');

        $data = $service->getAllTemplates($broker);

        return ResponseFormatter::success($data, 'All broker questionnaire templates retrieved');
    }




    /**
     * @OA\Get(
     *   path="/api/v1/broker/questionnaire-broker",
     *   tags={"Brokers"},
     *   operationId="listQuestionnaireByBroker",
     *   summary="List questionnaire milik broker yang terautentikasi",
     *   description="Mengembalikan daftar questionnaire milik broker berdasarkan kredensial X-Api-Key dan X-Secret-Key pada header.",
     *   security={{"XApiKey": {}, "XSecretKey": {}}},
     *
     *   @OA\Response(
     *     response=200,
     *     description="Sukses (data ada atau kosong)",
     *     @OA\MediaType(
     *       mediaType="application/json",
     *       @OA\Schema(
     *         oneOf={
     *           @OA\Schema(ref="#/components/schemas/ListByBrokerSuccessFull"),
     *           @OA\Schema(ref="#/components/schemas/ListByBrokerSuccessEmpty")
     *         }
     *       ),
     *       @OA\Examples(
     *         example="success_full",
     *         summary="Contoh sukses dengan data",
     *         value={
     *           "code":200,
     *           "status":"success",
     *           "message":"Daftar questionnaire milik broker berhasil diambil",
     *           "data":{
     *             "broker_id":12,
     *             "broker_name":"PT Contoh Broker",
     *             "questionnaires":{
     *               {
     *                 "qnr_id":"QNR-00001",
     *                 "questionnaire_name":"Ciputra Life - Health Questionnaire",
     *                 "questionnaire_description":"Screening awal untuk produk A",
     *                 "questionnaire_json":{"questions":{}},
     *                 "created_at":"2025-08-28 10:21:33"
     *               }
     *             }
     *           }
     *         }
     *       ),
     *       @OA\Examples(
     *         example="success_empty",
     *         summary="Contoh sukses tapi kosong",
     *         value={
     *           "code":200,
     *           "status":"success",
     *           "message":"X-Api-Key & X-Secret-Key sudah sesuai tapi broker ini belum memiliki questionnaire",
     *           "data":{}
     *         }
     *       )
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=401,
     *     description="Unauthorized (header salah/kurang)",
     *     @OA\JsonContent(ref="#/components/schemas/UnauthorizedError")
     *   ),
     *   @OA\Response(
     *     response=500,
     *     description="Kesalahan server",
     *     @OA\JsonContent(ref="#/components/schemas/ServerError")
     *   ),
     *
     *   @OA\Parameter(
     *     name="X-Api-Key",
     *     in="header",
     *     required=true,
     *     description="API Key milik broker",
     *     @OA\Schema(type="string")
     *   ),
     *   @OA\Parameter(
     *     name="X-Secret-Key",
     *     in="header",
     *     required=true,
     *     description="Secret Key milik broker",
     *     @OA\Schema(type="string")
     *   )
     * )
     */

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

            // ===== helper: konversi apapun ke STRING JSON =====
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
                    // sudah JSON? (diawali { atau [) -> biarkan
                    if ($trim !== '' && in_array($trim[0], ['{', '['])) {
                        return $val;
                    }
                    // string biasa -> jadikan JSON string yang valid
                    return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                // tipe lain / null -> string kosong
                return '';
            };

            // ===== helper: deteksi "list" sederhana (fallback untuk PHP < 8.1) =====
            $isList = function ($arr): bool {
                if (!is_array($arr))
                    return false;
                if (function_exists('array_is_list'))
                    return array_is_list($arr);
                // fallback: cek numeric keys berurutan mulai 0
                return $arr === [] || array_keys($arr) === range(0, count($arr) - 1);
            };

            // ===== normalisasi raw data dari service =====
            $raw = $result['data'] ?? [];

            $items = collect(is_array($raw) ? $raw : [$raw])
                // flatten 1 level bila item berupa list of objects/arrays
                ->flatMap(function ($row) use ($isList) {
                    if (
                        is_array($row) && $isList($row) && !empty($row)
                        && (is_array($row[0]) || is_object($row[0]))
                    ) {
                        return $row; // pecah elemen di dalamnya
                    }
                    return [$row];
                })
                // buang scalar (angka/string acak) supaya data rapi
                ->filter(fn($row) => is_array($row) || is_object($row))
                // map tiap item -> array + konversi kandidat JSON ke STRING JSON
                ->map(function ($row) use ($toJsonString) {
                    // pastikan jadi array
                    if ($row instanceof \Illuminate\Contracts\Support\Arrayable) {
                        $arr = $row->toArray();
                    } elseif (is_object($row)) {
                        $arr = method_exists($row, 'toArray') ? $row->toArray() : (array) $row;
                    } else {
                        $arr = (array) $row;
                    }

                    // 1) konversi key spesifik yang sering dipakai
                    foreach (['questionnaire_json', 'answers_json', 'survey_answer'] as $key) {
                        if (array_key_exists($key, $arr)) {
                            $arr[$key] = $toJsonString($arr[$key]);
                        }
                    }

                    // 2) konversi SEMUA key yang berakhiran "_json" (biar generik)
                    foreach ($arr as $k => $v) {
                        if (is_string($k) && str_ends_with($k, '_json')) {
                            $arr[$k] = $toJsonString($v);
                        }
                    }

                    // 3) handle nested umum seperti $arr['questionnaire']['questionnaire_json']
                    if (isset($arr['questionnaire']) && is_array($arr['questionnaire'])) {
                        foreach ($arr['questionnaire'] as $k => $v) {
                            if ($k === 'questionnaire_json' || (is_string($k) && str_ends_with($k, '_json'))) {
                                $arr['questionnaire'][$k] = $toJsonString($v);
                            }
                        }
                    }

                    return $arr;
                })
                ->values();

            // ===== response standar kamu =====
            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => 'Daftar questionnaire milik broker berhasil diambil',
                'data' => $items,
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
