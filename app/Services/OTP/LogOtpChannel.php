<?php

namespace App\Services\OTP;

use App\Contracts\OTPServiceInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Canal de desenvolvimento para o código de verificação do login do cliente: não envia nada,
 * registra o código no log e o deixa disponível na sessão para a tela de testes.
 *
 * Não é um envio de SMS. Em produção ele se recusa a operar: lá é preciso um provedor real
 * (SMS/WhatsApp) implementando OTPServiceInterface e configurado em services.otp.driver.
 */
class LogOtpChannel implements OTPServiceInterface
{
    public function send(string $phone, string $code): bool
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Nenhum provedor de SMS/WhatsApp configurado para o código de verificação.');
        }

        session()->flash('dev_otp_code', $code);
        Log::info("Código de verificação (somente desenvolvimento) para o final {$this->tail($phone)}: {$code}");

        return true;
    }

    private function tail(string $phone): string
    {
        return substr($phone, -4);
    }
}
