{{--
    Calculadora de deslocamento. O veículo vem do Perfil; a partida é a localização do aparelho ou um pino
    arrastado no mapa (começa na Região Metropolitana do Recife). O resultado aparece em cada card de visita
    (elementos com data-travel-url), dentro do mesmo x-data.
--}}
@php
    $user = auth()->user();
    $hasVehicle = $user->vehicle_km_per_liter > 0 && $user->fuel_price_per_liter > 0;
    // Partida padrão quando o aparelho ainda não tem uma: só o endereço do próprio profissional (sem ele, não calcula)
    $home = $user->latitude !== null
        ? ['lat' => (float) $user->latitude, 'lng' => (float) $user->longitude, 'source' => 'home']
        : null;
@endphp
<section class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm mb-6" aria-labelledby="travel-title">
    <h2 id="travel-title" class="text-lg font-black text-gray-900">Deslocamento</h2>
    <p class="text-sm text-gray-600 mt-1">
        @if ($hasVehicle)
            Veículo: {{ number_format((float) $user->vehicle_km_per_liter, 1, ',', '.') }} km/L · R$ {{ number_format((float) $user->fuel_price_per_liter, 2, ',', '.') }}/L.
            <a href="{{ route('app.professional.profile') }}" class="font-bold text-gray-900 underline">Alterar no perfil</a>
        @else
            <a href="{{ route('app.professional.profile') }}" class="font-bold text-gray-900 underline">Cadastre o seu veículo no perfil</a> para ver litros e custo.
        @endif
    </p>

    <div class="mt-4 grid grid-cols-2 gap-2">
        <button type="button" @click="locate()" class="min-h-[44px] px-3 rounded-xl bg-gray-100 text-gray-900 font-bold text-sm disabled:opacity-50" :disabled="busy">Usar minha localização</button>
        <button type="button" @click="openMap()" class="min-h-[44px] px-3 rounded-xl bg-gray-100 text-gray-900 font-bold text-sm disabled:opacity-50" :disabled="busy">Marcar no mapa</button>
    </div>

    <div x-show="mapOpen" x-cloak class="mt-3">
        <p class="text-xs font-bold text-gray-500 mb-2">Arraste o pino (ou toque no mapa) até o ponto de partida.</p>
        <div x-ref="map" class="h-72 w-full rounded-2xl overflow-hidden bg-gray-100 z-0" role="application" aria-label="Mapa para marcar o ponto de partida"></div>
        <div class="mt-2 flex gap-2">
            <button type="button" @click="usePin()" class="flex-1 min-h-[44px] rounded-xl bg-brand text-white font-bold text-sm">Partir deste ponto</button>
            <button type="button" @click="mapOpen = false" class="min-h-[44px] px-4 rounded-xl bg-gray-100 text-gray-900 font-bold text-sm">Fechar mapa</button>
        </div>
    </div>

    <p x-show="coords" x-cloak class="mt-3 text-sm font-bold text-gray-900 border-l-4 border-brand pl-3" x-text="'Saindo de ' + ({ gps: 'onde você está agora', saved: 'o último ponto que você usou', home: 'o seu endereço do cadastro' }[source] || 'o ponto marcado no mapa')"></p>
    <p x-show="message" x-cloak x-text="message" class="mt-2 text-sm font-bold text-gray-600" role="status" aria-live="polite"></p>

    <p class="text-xs text-gray-500 mt-4">
        Valores estimados: o gasto real depende do trânsito, do caminho e do jeito de dirigir. Ida, volta ou as duas: escolha no perfil.
    </p>
    <p x-show="attribution" x-cloak x-text="attribution" class="text-xs text-gray-400 mt-1"></p>
</section>

<script>
    function travelPanel() {
        // Centro inicial do mapa: Região Metropolitana do Recife
        const RECIFE = [-8.0539, -34.8811];
        const saved = () => { try { return JSON.parse(localStorage.getItem('prumo:partida')); } catch (e) { return null; } };

        return {
            coords: null, source: null, busy: false, message: '', attribution: '', results: {},
            mapOpen: false, map: null, pin: null,
            locate() {
                if (!navigator.geolocation) { this.message = 'Este aparelho não informa a localização. Use "Marcar no mapa".'; return; }
                this.busy = true; this.message = 'Pedindo a sua localização…';
                navigator.geolocation.getCurrentPosition(
                    (position) => { this.busy = false; this.setOrigin(position.coords.latitude, position.coords.longitude, 'gps'); },
                    () => { this.busy = false; this.message = 'Não foi possível usar a sua localização (permissão negada ou sinal indisponível). Use "Marcar no mapa".'; },
                    { timeout: 10000, maximumAge: 300000 }
                );
            },
            async openMap() {
                this.mapOpen = true;
                await this.$nextTick();
                if (!this.map) {
                    try {
                        const L = await window.loadMap();
                        const start = this.coords ? [this.coords.lat, this.coords.lng] : (saved() || RECIFE);
                        this.map = L.map(this.$refs.map).setView(start, this.coords || saved() ? 15 : 11);
                        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© colaboradores do OpenStreetMap' }).addTo(this.map);
                        const icon = L.divIcon({ className: '', html: '<div style="width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:rgb(var(--brand-rgb));border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4)"></div>', iconSize: [28, 28], iconAnchor: [14, 28] });
                        this.pin = L.marker(start, { draggable: true, icon, keyboard: true, title: 'Ponto de partida' }).addTo(this.map);
                        this.map.on('click', (e) => this.pin.setLatLng(e.latlng));
                        // Ajusta o mapa quando o contêiner ganha tamanho (ele é criado enquanto ainda aparece na tela)
                        const map = this.map;
                        new ResizeObserver(() => { if (map.getContainer().clientWidth) { map.invalidateSize(); map.setView(map.getCenter(), map.getZoom(), { reset: true }); } }).observe(this.$refs.map);
                    } catch (e) {
                        this.mapOpen = false; this.message = 'Não foi possível abrir o mapa agora. Use "Usar minha localização".'; return;
                    }
                }
                this.map.invalidateSize();
            },
            usePin() {
                const { lat, lng } = this.pin.getLatLng();
                this.mapOpen = false;
                this.setOrigin(lat, lng, 'map');
            },
            setOrigin(lat, lng, source) {
                this.coords = { lat, lng }; this.source = source;
                try { localStorage.setItem('prumo:partida', JSON.stringify([lat, lng])); } catch (e) {}
                if (this.pin) this.pin.setLatLng([lat, lng]);
                this.calculate();
            },
            init() {
                // Partida da última vez (guardada só neste aparelho): calcula sem pedir de novo
                const last = saved();
                const home = @js($home);
                if (last) { this.coords = { lat: last[0], lng: last[1] }; this.source = 'saved'; this.calculate(); }
                else if (home) { this.coords = { lat: home.lat, lng: home.lng }; this.source = home.source; this.calculate(); }
                else if (document.querySelector('[data-travel-url]')) this.message = 'Você ainda não tem um ponto de partida. Use a sua localização ou marque no mapa para ver a distância e o combustível de cada serviço.';
            },
            // Todos os cartões num pedido só. O servidor guarda as distâncias por partida: reabrir a tela com a
            // mesma partida não consulta o provedor de rotas; ele só é consultado quando a partida muda.
            async calculate() {
                if (!this.coords) { this.message = 'Escolha o ponto de partida.'; return; }
                const cards = [...document.querySelectorAll('[data-travel-ref]')];
                if (!cards.length) { this.message = 'Nenhum serviço para calcular.'; return; }
                const params = new URLSearchParams({ lat: this.coords.lat, lng: this.coords.lng });
                new Set(cards.map((card) => card.dataset.travelRef)).forEach((ref) => params.append(ref[0] === 'v' ? 'visits[]' : 'requests[]', ref.slice(1)));
                this.busy = true; this.message = 'Calculando…';
                try {
                    const response = await fetch(@js(route('app.travel.estimate_all')) + '?' + params, { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    cards.forEach((card) => {
                        const result = response.ok ? data.results[card.dataset.travelRef] : null;
                        this.results[card.dataset.key] = result || { error: data.message || 'Não foi possível calcular este serviço.' };
                        if (result && !result.error) this.attribution = result.attribution;
                    });
                    this.message = '';
                } catch (e) {
                    this.message = 'Sem conexão com o servidor. Tente de novo.';
                }
                this.busy = false;
            },
            // Trechos a mostrar conforme a preferência do perfil (os dois são sempre calculados)
            legs(result) {
                const oneWay = { label: 'Ida', ...result.one_way };
                const roundTrip = { label: 'Ida e volta', ...result.round_trip };
                return result.display === 'both' ? [oneWay, roundTrip] : (result.display === 'round_trip' ? [roundTrip] : [oneWay]);
            },
            format(value, digits) { return Number(value).toLocaleString('pt-BR', { minimumFractionDigits: digits, maximumFractionDigits: digits }); },
        };
    }
</script>
