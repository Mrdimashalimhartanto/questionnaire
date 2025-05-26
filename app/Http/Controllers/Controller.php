<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="API Questionnaire Broker - Questionnaire System",
 *     version="1.0.0",
 *     description="Dokumentasi Swagger untuk sistem questionnaire oleh broker.",
 *     @OA\Contact(
 *         email="support@ciputralife.com"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="ApiKeyAuth",
 *     type="apiKey",
 *     in="header",
 *     name="X-Api-Key"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="SecretKeyAuth",
 *     type="apiKey",
 *     in="header",
 *     name="X-Secret-Key"
 * )
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
