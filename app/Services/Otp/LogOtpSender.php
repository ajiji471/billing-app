<?php

namespace App\Services\Otp;

class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code): void
    {
        // WA sungguhan baru di fase 5; sekarang kode tampil di log agar uji jalan.
        logger()->info("[OTP] {$phone} => {$code}");
    }
}
