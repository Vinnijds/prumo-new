<?php

namespace App\View\Composers;

use App\Models\Business;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

/**
 * Disponibiliza $brand (nome público e logotipo da empresa) para os layouts.
 */
class BrandingComposer
{
    public function compose(View $view): void
    {
        $view->with('brand', $this->brand());
    }

    private function brand(): object
    {
        // Calculado uma vez por requisição (vários layouts usam o mesmo valor)
        $request = request();
        if ($request->attributes->has('brand')) {
            return $request->attributes->get('brand');
        }

        try {
            $business = \App\Support\Company::business();

            $brand = (object) [
                'name' => $business?->name ?: config('app.name'),
                'logoUrl' => $business?->logo_url,
            ];
        } catch (QueryException $e) {
            // Banco indisponível ou sem migrations: a identidade nunca deve derrubar a página
            $brand = (object) ['name' => config('app.name'), 'logoUrl' => null];
        }

        $request->attributes->set('brand', $brand);

        return $brand;
    }
}
