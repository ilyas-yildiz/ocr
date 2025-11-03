<?php

namespace App\Http\Controllers;

use App\Services\OcrService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class OcrController extends Controller
{
    protected $ocrService;

    public function __construct(OcrService $ocrService)
    {
        $this->ocrService = $ocrService;
    }

    /**
     * OCR işlemi formunu göster
     */
    public function index()
    {
        return view('ocr.index');
    }

    /**
     * Dosya yükleme ve OCR işlemi
     */
    public function process(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document' => 'required|file|mimes:jpeg,png,jpg,gif,webp|max:10240', // 10MB
            'prompt' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('document');
            $prompt = $request->input('prompt');

            // Dosya formatını kontrol et
            if (!$this->ocrService->isSupportedFormat($file->getMimeType())) {
                return response()->json([
                    'success' => false,
                    'error' => 'Desteklenmeyen dosya formatı: ' . $file->getMimeType()
                ], 400);
            }

            // OCR işlemini başlat
            $result = $this->ocrService->processUploadedFile($file, $prompt);

            return response()->json([
                'success' => true,
                'text' => $result,
                'filename' => $file->getClientOriginalName()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'OCR işlemi sırasında hata: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API endpoint için OCR işlemi
     */
    public function apiProcess(Request $request): JsonResponse
    {
        return $this->process($request);
    }
}