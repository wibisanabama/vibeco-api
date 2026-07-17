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
        $this->apiKey = request()->header('X-Gemini-API-Key') ?: config('services.gemini.key');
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
     * Detailed classroom cleanliness analysis with custom categories and object findings.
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
                          "Analyze the provided images of a classroom.\n\n" .
                          "Provide specific details in Indonesian language:\n" .
                          "- 'skor_total': overall score from 0 to 100.\n" .
                          "- 'kategori': category based on score (e.g. 'Sangat Bersih', 'Bersih', 'Cukup Bersih', 'Kotor').\n" .
                          "- 'aspek_penilaian': evaluate four aspects:\n" .
                          "  1. 'kebersihan_lantai' (skor 0-100, catatan: description)\n" .
                          "  2. 'kerapian_meja_kursi' (skor 0-100, catatan: description)\n" .
                          "  3. 'kebersihan_papan_tulis' (skor 0-100, catatan: description)\n" .
                          "  4. 'manajemen_sampah' (skor 0-100, catatan: description)\n" .
                          "- 'temuan_objek': list of specific items/objects found messy or dirty.\n" .
                          "- 'saran_perbaikan': list of actionable suggestions/steps to improve cleanliness/neatness.\n\n" .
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
                            'skor_total' => [
                                'type' => 'INTEGER',
                                'description' => 'Overall total score from 0 to 100'
                            ],
                            'kategori' => [
                                'type' => 'STRING',
                                'description' => 'Category based on score'
                            ],
                            'aspek_penilaian' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'kebersihan_lantai' => [
                                        'type' => 'OBJECT',
                                        'properties' => [
                                            'skor' => ['type' => 'INTEGER'],
                                            'catatan' => ['type' => 'STRING']
                                        ],
                                        'required' => ['skor', 'catatan']
                                    ],
                                    'kerapian_meja_kursi' => [
                                        'type' => 'OBJECT',
                                        'properties' => [
                                            'skor' => ['type' => 'INTEGER'],
                                            'catatan' => ['type' => 'STRING']
                                        ],
                                        'required' => ['skor', 'catatan']
                                    ],
                                    'kebersihan_papan_tulis' => [
                                        'type' => 'OBJECT',
                                        'properties' => [
                                            'skor' => ['type' => 'INTEGER'],
                                            'catatan' => ['type' => 'STRING']
                                        ],
                                        'required' => ['skor', 'catatan']
                                    ],
                                    'manajemen_sampah' => [
                                        'type' => 'OBJECT',
                                        'properties' => [
                                            'skor' => ['type' => 'INTEGER'],
                                            'catatan' => ['type' => 'STRING']
                                        ],
                                        'required' => ['skor', 'catatan']
                                    ]
                                ],
                                'required' => ['kebersihan_lantai', 'kerapian_meja_kursi', 'kebersihan_papan_tulis', 'manajemen_sampah']
                            ],
                            'temuan_objek' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                                'description' => 'List of specific messy/dirty items'
                            ],
                            'saran_perbaikan' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                                'description' => 'List of suggestions/recommendations'
                            ]
                        ],
                        'required' => ['skor_total', 'kategori', 'aspek_penilaian', 'temuan_objek', 'saran_perbaikan']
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

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Failed to parse detailed Gemini response text', ['text' => $responseText]);
            throw new Exception("Gemini API did not return the expected JSON structure.");
        }

        // Support both old and new formats for maximum backward compatibility and testing
        $skorTotal = (int) ($parsed['skor_total'] ?? $parsed['score'] ?? 0);
        $kategori = (string) ($parsed['kategori'] ?? 'Bersih');
        
        $aspekPenilaian = (array) ($parsed['aspek_penilaian'] ?? [
            'kebersihan_lantai' => ['skor' => $skorTotal, 'catatan' => 'Analisis otomatis'],
            'kerapian_meja_kursi' => ['skor' => $skorTotal, 'catatan' => 'Analisis otomatis'],
            'kebersihan_papan_tulis' => ['skor' => $skorTotal, 'catatan' => 'Analisis otomatis'],
            'manajemen_sampah' => ['skor' => $skorTotal, 'catatan' => 'Analisis otomatis']
        ]);
        
        $temuanObjek = (array) ($parsed['temuan_objek'] ?? $parsed['findings'] ?? []);
        $saranPerbaikan = (array) ($parsed['saran_perbaikan'] ?? []);

        return [
            'skor_total' => $skorTotal,
            'kategori' => $kategori,
            'aspek_penilaian' => $aspekPenilaian,
            'temuan_objek' => $temuanObjek,
            'saran_perbaikan' => $saranPerbaikan
        ];
    }

    /**
     * Validate if images are sharp (not blurry) and represent a classroom.
     *
     * @param array $imagePaths
     * @return array ['valid' => bool, 'reason' => string|null]
     */
    public function validateImages(array $imagePaths): array
    {
        if (empty($this->apiKey)) {
            throw new Exception("Gemini API key is not configured.");
        }

        $parts = [
            [
                'text' => "Analyze the provided image(s). Determine if any of the images are: \n" .
                          "1. Extremely blurry or low quality.\n" .
                          "2. NOT pictures of a school classroom (e.g. random objects, outdoor landscapes, documents, selfies, people's faces as primary content).\n\n" .
                          "Respond ONLY with a JSON object matching this schema:\n" .
                          "{\n" .
                          "  \"valid\": true/false,\n" .
                          "  \"reason\": \"Detailed explanation in Indonesian why it is invalid, or empty string if valid\"\n" .
                          "}"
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
            throw new Exception("No valid images provided for validation.");
        }

        $response = Http::timeout(20)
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
                            'valid' => [
                                'type' => 'BOOLEAN',
                                'description' => 'Whether the images are sharp and represent a classroom'
                            ],
                            'reason' => [
                                'type' => 'STRING',
                                'description' => 'Explanation in Indonesian if invalid, or empty string'
                            ]
                        ],
                        'required' => ['valid', 'reason']
                    ]
                ]
            ]);

        if ($response->failed()) {
            Log::warning('Gemini API image validation check failed, defaulting to valid: ' . $response->reason());
            return ['valid' => true, 'reason' => null];
        }

        $result = $response->json();
        $responseText = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$responseText) {
            return ['valid' => true, 'reason' => null];
        }

        $parsed = json_decode($responseText, true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($parsed['valid'])) {
            return ['valid' => true, 'reason' => null];
        }

        return [
            'valid' => (bool) $parsed['valid'],
            'reason' => $parsed['valid'] ? null : (string) ($parsed['reason'] ?? 'Gambar terdeteksi buram atau bukan foto ruang kelas.')
        ];
    }
}
