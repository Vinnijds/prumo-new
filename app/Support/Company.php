<?php

namespace App\Support;

use App\Models\Business;

/**
 * A empresa de energia solar que o sistema atende (uma só).
 *
 * Qual é: a de slug COMPANY_SLUG (config app.company_slug) ou, sem essa configuração, a única cadastrada.
 * Com mais de uma empresa no banco e sem COMPANY_SLUG, nenhuma é escolhida: os dados ficam inacessíveis
 * (falha fechada, ver BelongsToBusiness). Isso importa porque o banco de produção ainda guarda dados de
 * outras empresas da época da plataforma (ver docs/DATABASE.md).
 *
 * O resultado fica guardado no contêiner da aplicação; o middleware ResolveCompany o renova a cada requisição.
 */
class Company
{
    private const KEY = 'company.current';

    public static function business(): ?Business
    {
        $app = app();

        if ($app->bound(self::KEY)) {
            return $app->make(self::KEY);
        }

        $business = self::resolve();

        // Só guarda quando encontrou: a empresa pode ser criada depois (instalação, seeders, testes)
        if ($business) {
            $app->instance(self::KEY, $business);
        }

        return $business;
    }

    public static function id(): ?int
    {
        return self::business()?->id;
    }

    /** Esquece a empresa guardada (lida de novo na próxima consulta). */
    public static function forget(): void
    {
        app()->forgetInstance(self::KEY);
    }

    private static function resolve(): ?Business
    {
        if ($slug = config('app.company_slug')) {
            return Business::where('slug', $slug)->first();
        }

        $businesses = Business::limit(2)->get();

        return $businesses->count() === 1 ? $businesses->first() : null;
    }
}
