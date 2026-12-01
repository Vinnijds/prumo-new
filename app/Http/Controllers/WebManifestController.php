<?php

namespace App\Http\Controllers;

use App\Support\BrandPalette;
use App\Support\Company;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Manifesto PWA leve gerado a partir da empresa (nome, cor e ícone),
 * permitindo adicionar o app à tela inicial do celular.
 */
class WebManifestController extends Controller
{
    public function __invoke(): Response
    {
        $business = Company::business();
        $name = $business?->name ?: config('app.name');
        $theme = $business?->accentColor() ?? BrandPalette::DEFAULT;
        $iconUrl = $business?->logo_url ?: asset('favicon.svg');
        $isSvg = str_ends_with(strtolower($iconUrl), '.svg');

        $manifest = [
            'name' => $name,
            'short_name' => Str::limit($name, 16, ''),
            'description' => 'Solicitação e acompanhamento de serviços de energia solar.',
            'start_url' => '/app/home',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#F6F7F8',
            'theme_color' => $theme,
            'lang' => 'pt-BR',
            'icons' => [
                [
                    'src' => $iconUrl,
                    'sizes' => $isSvg ? 'any' : '512x512',
                    'type' => $isSvg ? 'image/svg+xml' : 'image/png',
                    'purpose' => 'any',
                ],
            ],
        ];

        return response(json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
