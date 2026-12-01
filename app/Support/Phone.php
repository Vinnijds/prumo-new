<?php

namespace App\Support;

/**
 * Telefone brasileiro para exibição: "11999990000" → "(11) 99999-0000". Outros formatos ficam como estão.
 */
class Phone
{
    public static function format(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return match (strlen($digits)) {
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            default => (string) $phone,
        };
    }
}
