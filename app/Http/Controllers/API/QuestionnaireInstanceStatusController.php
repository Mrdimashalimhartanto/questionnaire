<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Questionnaire\QuestionnaireInstanceService;
use Illuminate\Http\Request;

class QuestionnaireInstanceStatusController extends Controller
{
    public function checkStatus(string $qnr_id, QuestionnaireInstanceService $service)
    {
        try {
            // Ambil data instance berdasarkan qnr_id
            $data = $service->getByQnrId($qnr_id);

            // Tentukan status berdasarkan expired_at dan status instance
            $expiredAt = $data['expired_at'] ?? null;
            $status = $data['status'] ?? 'active';

            if ($expiredAt && now()->gt($expiredAt)) {
                // Jika sudah lewat expired_at, ubah status menjadi expired
                $service->markAsExpired($qnr_id);
                $status = 'expired';
            }

            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => 'Questionnaire status fetched successfully.',
                'data' => [
                    'qnr_id' => $data['qnr_id'],
                    'status' => $status,
                    'is_answered' => $data['is_answered'] ?? false,
                    'expired_at' => $expiredAt,
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Questionnaire instance not found.',
            ], 404);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Failed to fetch questionnaire status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
