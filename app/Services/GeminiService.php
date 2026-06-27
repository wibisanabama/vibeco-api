<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class GeminiService
{
    protected ?string $apiKey;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
        $this->model = config('services.gemini.model', 'gemini-2.0-flash');
    }

    /**
     * Analyze school cleanliness images.
     *
     * @param array<string> $imagePaths Absolute file paths of the uploaded images
     * @return array{score: int, findings: array<string>}
     * @throws Exception
     */
    public function analyzeCleanliness(array $imagePaths): array
    {
        if (empty($this->apiKey)) {
            throw new Exception("Gemini API key is not configured.");
        }

        $parts = [
            [
                'text' => "You are an AI inspector for school cleanliness (ZieClean). " .
                          "Analyze the cleanliness of the classroom or school area shown in the provided images. " .
                          "Rate the cleanliness on a scale from 0 to 100, where 0 is extremely dirty and 100 is perfectly clean. " .
                          "List specific cleanliness issues or findings in Indonesian language (e.g. 'lantai kotor', 'meja berantakan', 'sampah berserakan'). " .
                          "Provide your response as a strict JSON object with two fields: " .
                          "- 'score': integer from 0 to 100 " .
                          "- 'findings': array of strings listing the issues " .
                          "Return ONLY the raw JSON object, without markdown formatting."
            ]
        ];

        foreach ($imagePaths as $path) {
            $realPath = is_string($path) ? $path : (method_exists($path, 'getRealPath') ? $path->getRealPath() : null);
            if (!$realPath || !file_exists($realPath)) {
                continue;
            }

            $mimeType = mime_content_type($realPath) ?: 'image/jpeg';
            $base64Data = base64_encode(file_get_contents($realPath));

            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mimeType,
                    'data' => $base64Data
                ]
            ];
        }

        if (count($parts) === 1) {
            throw new Exception("No valid images provided for analysis.");
        }

        $response = Http::timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [

                'contents' => [
                    [
                        'parts' => $parts
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'score' => [
                                'type' => 'INTEGER',
                                'description' => 'Cleanliness score from 0 (dirty) to 100 (perfectly clean)'
                            ],
                            'findings' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'STRING'
                                ],
                                'description' => 'List of specific cleanliness findings/issues identified in the images'
                            ]
                        ],
                        'required' => ['score', 'findings']
                    ]
                ]
            ]);

        if ($response->failed()) {
            Log::error('Gemini API request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new Exception("Failed to analyze cleanliness images with Gemini API: " . $response->reason());
        }

        $result = $response->json();
        $responseText = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$responseText) {
            throw new Exception("Invalid response structure from Gemini API.");
        }

        $parsed = json_decode($responseText, true);

        if (json_last_error() !== JSON_ERROR_NONE || !isset($parsed['score']) || !isset($parsed['findings'])) {
            Log::error('Failed to parse Gemini response text', ['text' => $responseText]);
            throw new Exception("Gemini API did not return the expected JSON structure.");
        }

        return [
            'score' => (int) $parsed['score'],
            'findings' => (array) $parsed['findings']
        ];
    }

    /**
     * Detailed classroom cleanliness analysis with neatness and suggestions.
     *
     * @param array $imagePaths
     * @return array
     */
    public function analyzeClassroomCleanlinessDetail(array $imagePaths): array
    {
        if (empty($this->apiKey)) {
            throw new Exception("Gemini API key is not configured.");
        }

        $parts = [
            [
                'text' => "You are an AI inspector for school cleanliness and neatness. " .
                          "Analyze the provided images of a classroom. " .
                          "Rate two aspects on a scale from 0 to 100:\n" .
                          "1. Neatness (Kerapihan) - how organized, aligned, and tidy the furniture/items are.\n" .
                          "2. Cleanliness (Kebersihan) - how free of dust, dirt, stains, and trash the area is.\n\n" .
                          "Provide specific details in Indonesian language:\n" .
                          "- 'saran_perbaikan': text containing suggestions on what needs to be cleaned or tidied up.\n" .
                          "- 'hal_sudah_baik': text highlighting the positive aspects that are already clean/tidy.\n\n" .
                          "Return your response as a strict JSON object matching the requested schema."
            ]
        ];

        foreach ($imagePaths as $path) {
            $realPath = is_string($path) ? $path : (method_exists($path, 'getRealPath') ? $path->getRealPath() : null);
            if (!$realPath || !file_exists($realPath)) {
                continue;
            }

            $mimeType = mime_content_type($realPath) ?: 'image/jpeg';
            $base64Data = base64_encode(file_get_contents($realPath));

            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mimeType,
                    'data' => $base64Data
                ]
            ];
        }

        if (count($parts) === 1) {
            throw new Exception("No valid images provided for analysis.");
        }

        $response = Http::timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => [
                    [
                        'parts' => $parts
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'skor_kerapihan' => [
                                'type' => 'INTEGER',
                                'description' => 'Neatness score from 0 (very messy) to 100 (perfectly organized)'
                            ],
                            'skor_kebersihan' => [
                                'type' => 'INTEGER',
                                'description' => 'Cleanliness score from 0 (very dirty) to 100 (perfectly clean)'
                            ],
                            'analisis' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'saran_perbaikan' => [
                                        'type' => 'STRING',
                                        'description' => 'Detailed text containing recommendations for improvement in Indonesian'
                                    ],
                                    'hal_sudah_baik' => [
                                        'type' => 'STRING',
                                        'description' => 'Detailed text highlighting what is already clean and well-kept in Indonesian'
                                    ]
                                ],
                                'required' => ['saran_perbaikan', 'hal_sudah_baik']
                            ]
                        ],
                        'required' => ['skor_kerapihan', 'skor_kebersihan', 'analisis']
                    ]
                ]
            ]);

        if ($response->failed()) {
            Log::error('Gemini API detailed analysis request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new Exception("Failed to analyze classroom with Gemini API: " . $response->reason());
        }

        $result = $response->json();
        $responseText = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$responseText) {
            throw new Exception("Invalid response structure from Gemini API.");
        }

        $parsed = json_decode($responseText, true);

        if (json_last_error() !== JSON_ERROR_NONE 
            || !isset($parsed['skor_kerapihan']) 
            || !isset($parsed['skor_kebersihan']) 
            || !isset($parsed['analisis'])) {
            Log::error('Failed to parse detailed Gemini response text', ['text' => $responseText]);
            throw new Exception("Gemini API did not return the expected JSON structure.");
        }

        return [
            'skor_kerapihan' => (int) $parsed['skor_kerapihan'],
            'skor_kebersihan' => (int) $parsed['skor_kebersihan'],
            'analisis' => [
                'saran_perbaikan' => (string) ($parsed['analisis']['saran_perbaikan'] ?? ''),
                'hal_sudah_baik' => (string) ($parsed['analisis']['hal_sudah_baik'] ?? '')
            ]
        ];
    }
}
