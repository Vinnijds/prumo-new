<?php

namespace App\Http\Controllers;

use App\Services\Routing\NominatimGeocoder;
use App\Services\Routing\RoutingUnavailable;
use Illuminate\Http\Request;

/**
 * Endereço aproximado de um ponto marcado (localização atual ou pino no mapa), para pré-preencher
 * o formulário de endereço (<x-address-chooser>). Quem preenche confere e completa antes de salvar.
 * Usado no app do cliente e no painel do admin, cada um na própria sessão.
 */
class AddressFromPointController extends Controller
{
    public function __invoke(Request $request, NominatimGeocoder $geocoder)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $address = $geocoder->reverse((float) $data['lat'], (float) $data['lng']);
        } catch (RoutingUnavailable) {
            return response()->json(['message' => 'Não conseguimos buscar o endereço deste ponto agora. Preencha abaixo.'], 503);
        }

        return $address
            ? response()->json(['address' => $address])
            : response()->json(['message' => 'Não achamos um endereço neste ponto. Preencha abaixo.'], 404);
    }
}
