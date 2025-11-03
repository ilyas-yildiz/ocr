<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class OcrService
{
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.deepseek.api_key');
        $this->baseUrl = 'https://api.clarifai.com/v1/models/deepseek-ocr/outputs';
    }

    /**
     * Görsel dosyasını DeepSeek OCR ile işle
     */
    public function processImage($imagePath, $prompt = "Bu belgedeki metni çıkar ve düzenle.")
    {
        try {
            // Dosya varlığını kontrol et
            if (!file_exists($imagePath)) {
                throw new Exception("Dosya bulunamadı: " . $imagePath);
            }

            // Görseli base64'e çevir
            $imageData = base64_encode(file_get_contents($imagePath));
            $imageMimeType = mime_content_type($imagePath);

            // DeepSeek OCR API çağrısı
            $response = Http::withHeaders([
                'Authorization' => 'Key ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(60) // 60 saniye timeout
            ->post($this->baseUrl, [
                'inputs' => [
                    [
                        'data' => [
                            'image' => [
                                'base64' => $imageData
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $result = $response->json();
                return $this->extractTextFromResponse($result);
            }

            Log::error('DeepSeek OCR API Hatası', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            
            throw new Exception('OCR işlemi başarısız: ' . $response->status());

        } catch (Exception $e) {
            Log::error('OCR Servis Hatası: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Yüklenen dosyayı işle
     */
    public function processUploadedFile($uploadedFile, $customPrompt = null)
    {
        // Dosyayı geçici olarak kaydet
        $tempPath = $uploadedFile->getPathname();
        $originalName = $uploadedFile->getClientOriginalName();
        
        $prompt = $customPrompt ?? "Bu belgedeki metni çıkar ve düzenle. Dosya adı: " . $originalName;
        
        return $this->processImage($tempPath, $prompt);
    }

    /**
     * API yanıtından metni çıkar
     */
    protected function extractTextFromResponse($apiResponse)
    {
        // Clarifai API yanıt yapısına göre metni çıkar
        if (isset($apiResponse['outputs'][0]['data']['text']['raw'])) {
            return $apiResponse['outputs'][0]['data']['text']['raw'];
        }

        // Alternatif yanıt formatı
        if (isset($apiResponse['outputs'][0]['data']['concepts'])) {
            $concepts = $apiResponse['outputs'][0]['data']['concepts'];
            $texts = array_map(function($concept) {
                return $concept['name'];
            }, $concepts);
            return implode("\n", $texts);
        }

        throw new Exception('API yanıtında metin bulunamadı');
    }

    /**
     * Desteklenen dosya formatlarını kontrol et
     */
    public function isSupportedFormat($mimeType)
    {
        $supported = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        return in_array($mimeType, $supported);
    }
}