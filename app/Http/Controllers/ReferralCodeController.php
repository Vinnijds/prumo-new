<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Código de indicação de profissionais (admin ou profissional ativo). Gerar outro troca o anterior, que deixa
 * de valer; revogar apaga. O código só identifica quem indicou: não aprova nem dá acesso a nada.
 */
class ReferralCodeController extends Controller
{
    public function generate(Request $request)
    {
        $user = $request->user();
        abort_unless(($user->isAdmin() || $user->isProfessional()) && $user->status === 'active', 403);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $user->forceFill(['referral_code' => self::newCode()])->save();

                return back()->with('success', 'Novo código de indicação gerado. O anterior deixou de valer.');
            } catch (UniqueConstraintViolationException) {
                // colisão rara: tenta outro
            }
        }

        return back()->withErrors(['referral' => 'Não foi possível gerar o código agora. Tente de novo.']);
    }

    public function revoke(Request $request)
    {
        $request->user()->forceFill(['referral_code' => null])->save();

        return back()->with('success', 'Código de indicação desativado.');
    }

    /** Quem indicou: dono ativo (admin ou profissional) do código, na empresa atual; senão null. */
    public static function referrer(?string $code, ?int $businessId): ?User
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '' || !$businessId) {
            return null;
        }

        return User::where('referral_code', $code)->where('business_id', $businessId)
            ->whereIn('role', ['admin', 'professional'])->where('status', 'active')->first();
    }

    /** 8 caracteres sem os que se confundem (0/O, 1/I/L). */
    private static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return collect(range(1, 8))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
    }
}
