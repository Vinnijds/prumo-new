<?php

// Verificação em 2 etapas do login do cliente: usado só com OTP_ENABLED=true (ver PhoneVerificationController).

namespace App\Contracts;

interface OTPServiceInterface
{
    /**
     * Send an OTP code to a specific phone number.
     *
     * @param string $phone
     * @param string $code
     * @return bool
     */
    public function send(string $phone, string $code): bool;
}
