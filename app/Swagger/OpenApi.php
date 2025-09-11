<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * Root OpenAPI document & shared components.
 *
 * @OA\OpenApi(
 *   @OA\Info(
 *     title="API Questionnaire Broker - Questionnaire System",
 *     version="1.0.0",
 *     description="Dokumentasi Swagger untuk sistem questionnaire oleh broker.",
 *     @OA\Contact(email="support@ciputralife.com"),
 *     @OA\License(name="MIT", url="https://opensource.org/licenses/MIT")
 *   ),
 *   @OA\Server(url="http://backend-facinsurance.test", description="Local"),
 *   @OA\Server(url="https://api.facinsurance.example", description="Production")
 * )
 *
 * @OA\Tag(name="Questionnaire Instances", description="Ambil instance, submit jawaban, cek status, cancel")
 * @OA\Tag(name="Brokers", description="Registrasi/login/list")
 * @OA\Tag(name="PDF", description="Generate & download PDF")
 * @OA\Tag(name="OCR", description="OCR KTP")
 * @OA\Tag(name="Callbacks", description="Endpoint callback (internal)")
 *
 * @OA\SecurityScheme(
 *   securityScheme="BasicAuth",
 *   type="http",
 *   scheme="basic"
 * )
 * @OA\SecurityScheme(
 *   securityScheme="XApiKey",
 *   type="apiKey",
 *   in="header",
 *   name="X-Api-Key",
 *   description="API Key milik broker"
 * )
 * @OA\SecurityScheme(
 *   securityScheme="XSecretKey",
 *   type="apiKey",
 *   in="header",
 *   name="X-Secret-Key",
 *   description="Secret Key milik broker"
 * )
 *
 * @OA\Components(
 *   @OA\Schema(
 *     schema="Meta",
 *     type="object",
 *     @OA\Property(property="code", type="integer", example=200),
 *     @OA\Property(property="status", type="string", example="success"),
 *     @OA\Property(property="message", type="string", example="OK")
 *   ),
 *
 *   @OA\Schema(
 *     schema="ValidationErrors",
 *     type="object",
 *     additionalProperties=true,
 *     example={"email": {"Email sudah terdaftar."}}
 *   ),
 *
 *   @OA\Schema(
 *     schema="BrokerPublic",
 *     type="object",
 *     required={"id","broker_id","broker_name","email"},
 *     @OA\Property(property="id", type="integer", example=12),
 *     @OA\Property(property="broker_id", type="string", example="BRK-00012"),
 *     @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
 *     @OA\Property(property="email", type="string", example="broker@example.com"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-09-09T12:34:56+07:00")
 *   ),
 *
 *   @OA\Schema(
 *     schema="BrokerRegisterRequest",
 *     type="object",
 *     required={"broker_name","email","password"},
 *     @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
 *     @OA\Property(property="email", type="string", format="email", example="broker@example.com"),
 *     @OA\Property(property="password", type="string", format="password", example="S3cureP@ss!")
 *   ),
 *
 *   @OA\Schema(
 *     schema="BrokerRegisterResponse",
 *     type="object",
 *     @OA\Property(property="meta", ref="#/components/schemas/Meta"),
 *     @OA\Property(property="data", type="object",
 *       @OA\Property(property="id", type="integer", example=12),
 *       @OA\Property(property="broker_id", type="string", example="BRK-00012"),
 *       @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
 *       @OA\Property(property="email", type="string", example="broker@example.com"),
 *       @OA\Property(property="api_key", type="string", example="ab12cd34ef56..."),
 *       @OA\Property(property="secret_key", type="string", example="d3f4a6b7c8e9...")
 *     )
 *   ),
 *
 *   @OA\Schema(
 *     schema="BrokerListResponse",
 *     type="object",
 *     @OA\Property(property="meta", ref="#/components/schemas/Meta"),
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/BrokerPublic"))
 *   ),
 *
 *   @OA\Schema(
 *     schema="ErrorMeta422",
 *     allOf={
 *       @OA\Schema(ref="#/components/schemas/Meta"),
 *       @OA\Schema(
 *         @OA\Property(property="code", type="integer", example=422),
 *         @OA\Property(property="status", type="string", example="fail"),
 *         @OA\Property(property="message", type="string", example="Validasi gagal")
 *       )
 *     }
 *   ),
 *
 *   @OA\Schema(
 *     schema="ErrorMeta500",
 *     allOf={
 *       @OA\Schema(ref="#/components/schemas/Meta"),
 *       @OA\Schema(
 *         @OA\Property(property="code", type="integer", example=500),
 *         @OA\Property(property="status", type="string", example="error"),
 *         @OA\Property(property="message", type="string", example="Terjadi kesalahan saat mendaftarkan broker.")
 *       )
 *     }
 *   ),
 *
 *   @OA\Schema(
 *     schema="QuestionnaireItem",
 *     type="object",
 *     @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
 *     @OA\Property(property="questionnaire_name", type="string", example="Ciputra Life - Health Questionnaire"),
 *     @OA\Property(property="questionnaire_description", type="string", example="Screening awal untuk produk A"),
 *     @OA\Property(property="questionnaire_json", type="object", example={"questions": {}}),
 *     @OA\Property(property="created_at", type="string", example="2025-08-28 10:21:33")
 *   ),
 *
 *   @OA\Schema(
 *     schema="BrokerQuestionnaireData",
 *     type="object",
 *     @OA\Property(property="broker_id", type="integer", example=12),
 *     @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
 *     @OA\Property(
 *       property="questionnaires",
 *       type="array",
 *       @OA\Items(ref="#/components/schemas/QuestionnaireItem")
 *     )
 *   ),
 *
 *   @OA\Schema(
 *     schema="ListByBrokerSuccessFull",
 *     type="object",
 *     @OA\Property(property="code", type="integer", example=200),
 *     @OA\Property(property="status", type="string", example="success"),
 *     @OA\Property(property="message", type="string", example="Daftar questionnaire milik broker berhasil diambil"),
 *     @OA\Property(property="data", ref="#/components/schemas/BrokerQuestionnaireData")
 *   ),
 *
 *   @OA\Schema(
 *     schema="ListByBrokerSuccessEmpty",
 *     type="object",
 *     @OA\Property(property="code", type="integer", example=200),
 *     @OA\Property(property="status", type="string", example="success"),
 *     @OA\Property(property="message", type="string", example="X-Api-Key & X-Secret-Key sudah sesuai tapi broker ini belum memiliki questionnaire"),
 *     @OA\Property(property="data", type="array", @OA\Items())
 *   ),
 *
 *   @OA\Schema(
 *     schema="UnauthorizedError",
 *     type="object",
 *     @OA\Property(property="code", type="integer", example=401),
 *     @OA\Property(property="status", type="string", example="unauthorized"),
 *     @OA\Property(property="message", type="string", example="Invalid API credentials.")
 *   ),
 *
 *   @OA\Schema(
 *     schema="ServerError",
 *     type="object",
 *     @OA\Property(property="code", type="integer", example=500),
 *     @OA\Property(property="status", type="string", example="error"),
 *     @OA\Property(property="message", type="string", example="Terjadi kesalahan pada server")
 *   )
 * )
 */
class OpenApi
{
}
