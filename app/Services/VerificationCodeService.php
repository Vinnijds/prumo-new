<?php

// Verificação em 2 etapas do login do cliente: usado só com OTP_ENABLED=true (ver PhoneVerificationController).

namespace App\Services;

use App\Models\VerificationCode;
use App\Contracts\OTPServiceInterface;

class VerificationCodeService
{
    protected $otpProvider;

    public function __construct(OTPServiceInterface $otpProvider)
    {
        $this->otpProvider = $otpProvider;
    }

    public function generateAndSendCode($phone)
    {
        // Limpa códigos antigos para este número
        VerificationCode::where('phone', $phone)->delete();

        $code = (string) rand(1000, 9999);
        
        VerificationCode::create([
            'phone' => $phone,
            'code' => \Illuminate\Support\Facades\Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0
        ]);

        $this->otpProvider->send($phone, $code);

        return true;
    }

    public function validateCode($phone, $code)
    {
        $verification = VerificationCode::where('phone', $phone)
            ->where('expires_at', '>', now())
            ->first();

        if (!$verification) {
            return ['success' => false, 'error' => 'Código expirado ou não encontrado. Solicite um novo.'];
        }

        if ($verification->attempts >= 5) {
            $verification->delete();
            return ['success' => false, 'error' => 'Muitas tentativas falhas. O código foi invalidado.'];
        }

        if (!\Illuminate\Support\Facades\Hash::check($code, $verification->code)) {
            $verification->increment('attempts');
            return ['success' => false, 'error' => 'Código incorreto. Tente novamente.'];
        }

        $verification->delete(); // Usou com sucesso, destrói.
        
        return ['success' => true];
    }
}
