<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    
    public function sendNotification(string $token, string $title, string $body, array $data = []): bool
    {
        $response = Http::timeout(10)->post('https://fcm.googleapis.com/fcm/send', [
            'to' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $data,
        ]);

        if ($response->failed()) {
            Log::error('FCM notification sending failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;
        }

        return true;
    }
}
