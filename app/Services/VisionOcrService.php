<?php

namespace App\Services;

// use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\Feature;
use Google\Cloud\Vision\V1\Image;
use Google\Cloud\Vision\V1\AnnotateImageRequest;
use Google\Cloud\Vision\V1\Client\ImageAnnotatorClient;
use Illuminate\Support\Facades\Log;

class VisionOcrService
{
  public function extractText($imagePath)
  {
    putenv('GOOGLE_APPLICATION_CREDENTIALS=' . env('GOOGLE_APPLICATION_CREDENTIALS'));

    $client = new ImageAnnotatorClient();

    try {
      $imageData = file_get_contents($imagePath);

      if (!$imageData) {
        Log::error('Gagal membaca file gambar.');
        return null;
      }

      $image = (new Image())->setContent($imageData);
      $feature = (new Feature())->setType(Feature\Type::DOCUMENT_TEXT_DETECTION);

      $request = (new AnnotateImageRequest())
        ->setImage($image)
        ->setFeatures([$feature]);

      $batchRequest = new \Google\Cloud\Vision\V1\BatchAnnotateImagesRequest();
      $batchRequest->setRequests([$request]);

      $response = $client->batchAnnotateImages($batchRequest);
      $responses = $response->getResponses();

      if (count($responses) == 0) {
        Log::error('OCR gagal: Response kosong.');
        return null;
      }

      $annotation = $responses[0];

      if ($annotation->hasError()) {
        Log::error('OCR error: ' . $annotation->getError()->getMessage());
        return null;
      }

      $fullText = $annotation->getFullTextAnnotation();

      if ($fullText && $fullText->getText()) {
        Log::info('OCR berhasil. Text:', ['text' => $fullText->getText()]);
        return $fullText->getText();
      }

      Log::warning('OCR tidak menemukan teks apa pun.');
      return null;
    } catch (\Exception $e) {
      Log::error('Exception saat OCR: ' . $e->getMessage());
      return null;
    } finally {
      $client->close();
    }
  }
}