<?php

namespace App\Services\Otp;

use App\Models\OtpCode;

class OtpService
{
    public const TTL = 300;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private OtpSender $sender) {}

    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/\D+/', '', $phone);

        return str_starts_with($p, '0') ? '62'.substr($p, 1) : $p;
    }

    public function send(string $purpose, string $phone): void
    {
        $phone = self::normalizePhone($phone);
        $code = (string) random_int(100000, 999999);

        OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        OtpCode::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addSeconds(self::TTL),
            'ip' => request()?->ip(),
        ]);

        $this->sender->send($phone, $code);
    }

    public function verify(string $purpose, string $phone, string $code): bool
    {
        $phone = self::normalizePhone($phone);
        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS || $otp->expires_at->lt(now())) {
            return false;
        }

        if (! hash_equals($otp->code_hash, hash('sha256', $code))) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['used_at' => now()]);

        return true;
    }
}
