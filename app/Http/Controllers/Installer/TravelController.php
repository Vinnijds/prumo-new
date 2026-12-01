<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Models\ServiceLocation;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Services\Routing\RoutingProvider;
use App\Services\Routing\RoutingUnavailable;
use App\Services\TravelEstimate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Calculadora de deslocamento do profissional: dados do veículo no perfil (consumo e preço do litro) e,
 * para cada visita dele, distância de carro (ou em linha reta, sem provedor de rotas) a partir do ponto de partida (localização do aparelho ou
 * pino no mapa, sempre em coordenadas), litros e custo estimados.
 */
class TravelController extends Controller
{
    public function __construct(private RoutingProvider $routing)
    {
    }

    public function profile()
    {
        return view('installer.profile');
    }

    public function updateVehicle(Request $request)
    {
        // Aceita vírgula decimal (ex: 6,29)
        foreach (['vehicle_km_per_liter', 'fuel_price_per_liter'] as $field) {
            $request->merge([$field => str_replace(',', '.', (string) $request->input($field))]);
        }

        $data = $request->validate([
            'vehicle_km_per_liter' => ['required', 'numeric', 'gt:0', 'max:100'],
            'fuel_price_per_liter' => ['required', 'numeric', 'gt:0', 'max:50'],
        ], [
            'vehicle_km_per_liter.gt' => 'O consumo precisa ser maior que zero.',
            'fuel_price_per_liter.gt' => 'O preço precisa ser maior que zero.',
        ], ['vehicle_km_per_liter' => 'consumo (km/L)', 'fuel_price_per_liter' => 'preço do litro']);

        $request->user()->forceFill($data)->save();

        return back()->with('success', 'Dados do veículo salvos.');
    }

    public function estimate(Request $request, Visit $visit)
    {
        $this->authorize('work', $visit);

        return $this->estimateTo($request, $visit->serviceRequest->location);
    }

    /**
     * Estimativa para uma solicitação ainda sem profissional (a pegar) ou que o profissional já pediu ou pegou.
     * A resposta só tem distâncias e valores: nunca o endereço nem as coordenadas do cliente.
     */
    public function estimateRequest(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($this->canEstimate($request->user(), $serviceRequest), 403);

        return $this->estimateTo($request, $serviceRequest->location);
    }

    private function estimateTo(Request $request, ServiceLocation $location)
    {
        $from = $this->origin($request);
        $routed = $this->routeKmMany($from, $this->hasPosition($location) ? ['one' => $this->position($location)] : []);
        $result = $this->result($request->user(), $from, $location, $routed['one'] ?? null);

        return isset($result['error']) ? $this->fail($result['error'], $result['status']) : response()->json($result);
    }

    /**
     * Todos os cartões da tela numa resposta só (uma chamada ao provedor de rotas para os que não estão em cache).
     * visits[] = visitas do profissional; requests[] = serviços a pegar, pedidos ou pegos. Chaves: v{id} e r{id}.
     */
    public function estimateAll(Request $request)
    {
        $from = $this->origin($request);
        $data = $request->validate([
            'visits' => ['array', 'max:100'], 'visits.*' => ['integer'],
            'requests' => ['array', 'max:100'], 'requests.*' => ['integer'],
        ]);
        $user = $request->user();

        $locations = [];
        foreach (Visit::with('serviceRequest.location')->whereIn('id', $data['visits'] ?? [])->get() as $visit) {
            $locations['v' . $visit->id] = $user->can('work', $visit) ? $visit->serviceRequest->location : null;
        }
        foreach (ServiceRequest::with('location')->whereIn('id', $data['requests'] ?? [])->get() as $serviceRequest) {
            $locations['r' . $serviceRequest->id] = $this->canEstimate($user, $serviceRequest) ? $serviceRequest->location : null;
        }

        $ready = array_filter($locations, fn ($location) => $location && $this->hasPosition($location));
        $routed = $this->routeKmMany($from, array_map(fn ($location) => $this->position($location), $ready));

        $results = [];
        foreach ($locations as $key => $location) {
            $results[$key] = $location
                ? $this->result($user, $from, $location, $routed[$key] ?? null)
                : ['error' => 'Você não tem acesso a este serviço.'];
        }

        return response()->json(['results' => $results]);
    }

    private function origin(Request $request): array
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], ['lat.required' => 'Escolha o ponto de partida.', 'lng.required' => 'Escolha o ponto de partida.']);

        return [(float) $data['lat'], (float) $data['lng']];
    }

    private function canEstimate($user, ServiceRequest $serviceRequest): bool
    {
        return $user->status === 'active' && (
            ServiceRequest::open()->whereKey($serviceRequest->id)->exists()
            || $serviceRequest->interests()->where('professional_id', $user->id)->exists()
            || $serviceRequest->visits()->where('professional_id', $user->id)->exists()
        );
    }

    private function hasPosition(ServiceLocation $location): bool
    {
        return $location->latitude !== null && $location->longitude !== null;
    }

    private function position(ServiceLocation $location): array
    {
        return [(float) $location->latitude, (float) $location->longitude];
    }

    /**
     * Valores de um cartão. Só a ida é calculada; ida e volta = 2 × ida.
     * $routedKm: km pelas ruas; null = sem provedor ou ele falhou (linha reta, com aviso); false = sem caminho de carro.
     * Nunca devolve o endereço nem as coordenadas do cliente.
     */
    private function result($user, array $from, ServiceLocation $location, float|false|null $routedKm): array
    {
        // Só a posição já guardada do endereço (buscada em segundo plano, locations:geocode)
        if (!$this->hasPosition($location)) {
            return $location->geocode_not_found
                ? ['error' => 'Não encontramos o endereço do cliente no mapa.', 'status' => 422]
                : ['error' => 'Localizando o endereço do cliente no mapa. Tente de novo em alguns minutos.', 'status' => 503];
        }
        if ($routedKm === false) {
            return ['error' => 'Não há caminho de carro entre a partida e o endereço do cliente.', 'status' => 422];
        }

        $straight = $routedKm === null;
        $going = $straight ? TravelEstimate::straightLineKm($from[0], $from[1], ...$this->position($location)) : $routedKm;
        $kmPerLiter = $user->vehicle_km_per_liter ? (float) $user->vehicle_km_per_liter : null;
        $price = $user->fuel_price_per_liter ? (float) $user->fuel_price_per_liter : null;

        return [
            'one_way' => TravelEstimate::calculate($going, $kmPerLiter, $price),
            'round_trip' => TravelEstimate::calculate($going * 2, $kmPerLiter, $price) + ['return_km' => round($going, 1)],
            'display' => $user->travel_display ?: 'one_way',
            'straight_line' => $straight,
            // Linha reta sempre junto (pedido do cliente): referência ao lado da distância pelas ruas
            'straight_km' => round(TravelEstimate::straightLineKm($from[0], $from[1], ...$this->position($location)), 1),
            'attribution' => $straight ? 'Distância em linha reta (aproximada): o caminho pelas ruas é maior.' : $this->routing->attribution(),
        ];
    }

    /** Preferência de exibição: só ida, ida e volta, ou as duas. */
    public function updateDisplay(Request $request)
    {
        $data = $request->validate(['travel_display' => ['required', 'in:one_way,round_trip,both']], [], ['travel_display' => 'exibição']);
        $request->user()->forceFill($data)->save();

        return back()->with('success', 'Preferência de exibição salva.');
    }

    /**
     * Km de carro (só a ida) da partida até cada destino, guardados em cache por par de pontos (7 dias).
     * Só os pares sem cache vão ao provedor, todos numa chamada. Reabrir a tela com a mesma partida não consulta nada;
     * a partida muda quando o profissional usa a localização ou marca no mapa de novo.
     * Por destino: km; false = sem caminho; ausente = sem provedor ou falha (linha reta).
     *
     * @param  array<string, array{0: float, 1: float}>  $destinations
     */
    private function routeKmMany(array $from, array $destinations): array
    {
        if ($destinations === [] || !$this->routing->configured()) {
            return [];
        }

        // ~10 m de precisão: o GPS oscila um pouco, mas é outro ponto de partida se ele se mover
        $cacheKey = fn (array $to) => 'route:' . implode(',', array_map(fn ($value) => round($value, 4), [...$from, ...$to]));
        $found = [];
        $missing = [];
        foreach ($destinations as $key => $to) {
            $cached = Cache::get($cacheKey($to));
            if ($cached === null) {
                $missing[$key] = $to;
            } else {
                $found[$key] = $cached === 'sem-caminho' ? false : (float) $cached;
            }
        }
        if ($missing === []) {
            return $found;
        }

        try {
            $kms = $this->routing->drivingKmMany($from[0], $from[1], array_values($missing));
        } catch (RoutingUnavailable $e) {
            report($e);

            return $found;
        }

        foreach (array_keys($missing) as $index => $key) {
            $km = $kms[$index] ?? null;
            $found[$key] = $km ?? false;
            Cache::put($cacheKey($missing[$key]), $km ?? 'sem-caminho', now()->addDays(7));
        }

        return $found;
    }

    private function fail(string $message, int $status = 422)
    {
        return response()->json(['message' => $message], $status);
    }
}
