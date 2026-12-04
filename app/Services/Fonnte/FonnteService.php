<?php

namespace App\Services\Fonnte;

use Illuminate\Support\Facades\Http;

class FonnteService
{
    private const SEND_URL = 'https://api.fonnte.com/send';

    public function send(string $deviceToken, string $phone, string $message): void
    {
        $response = Http::withHeaders(['Authorization' => $deviceToken])
            ->connectTimeout(5)
            ->timeout(10)
            ->asForm()
            ->post(self::SEND_URL, [
                'target' => $phone,
                'message' => $message,
            ]);

        $response->throw();
    }
}
