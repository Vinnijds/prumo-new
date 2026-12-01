// Escolha do endereço por localização atual, pino no mapa ou digitação (componente <x-address-chooser>).
// O ponto vai em latitude/longitude e o endereço do ponto pré-preenche o formulário para conferir.
window.addressChooser = function addressChooser(config) {
    const RECIFE = [-8.0539, -34.8811];

    return {
        open: config.open, saved: config.saved,
        lat: config.lat ? Number(config.lat) : null, lng: config.lng ? Number(config.lng) : null,
        // choice: botão destacado (o que o cliente escolheu por último); source: de onde veio o ponto guardado
        source: config.lat ? 'map' : null, choice: config.lat ? 'map' : (config.open ? 'typed' : null), busy: false, message: '', mapOpen: false, map: null, pin: null,
        init() {
            // Campo obrigatório escondido: abre o formulário para o cliente ver o que falta
            this.$el.closest('form').addEventListener('invalid', (event) => {
                if (this.$refs.form.contains(event.target) && (!this.open || this.saved)) {
                    this.saved = false; this.open = true;
                    this.message = 'Informe o endereço do local para enviar.';
                }
            }, true);
        },
        field(name) { return this.$refs.form.querySelector(`[name="${name}"]`); },
        type() { this.choice = 'typed'; this.source = 'typed'; this.lat = this.lng = null; this.mapOpen = false; this.open = true; this.message = ''; this.$nextTick(() => this.field('postal_code')?.focus()); },
        locate() {
            if (!navigator.geolocation) { this.message = 'Este aparelho não informa a localização. Use "Marcar no mapa".'; return; }
            // Formulário some até o ponto chegar; depois abre preenchido para conferir
            this.choice = 'gps'; this.busy = true; this.mapOpen = false; this.open = false; this.message = 'Pedindo a sua localização…';
            navigator.geolocation.getCurrentPosition(
                (position) => { this.busy = false; this.setPoint(position.coords.latitude, position.coords.longitude, 'gps'); },
                () => { this.busy = false; this.message = 'Não foi possível usar a sua localização (permissão negada ou sinal indisponível). Use "Marcar no mapa" ou "Digitar endereço".'; },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
            );
        },
        async openMap() {
            this.choice = 'map'; this.mapOpen = true; this.open = false; this.message = '';
            await this.$nextTick();
            if (!this.map) {
                try {
                    const L = await window.loadMap();
                    const start = this.lat !== null ? [this.lat, this.lng] : RECIFE;
                    this.map = L.map(this.$refs.map).setView(start, this.lat !== null ? 17 : 11);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© colaboradores do OpenStreetMap' }).addTo(this.map);
                    const icon = L.divIcon({ className: '', html: '<div style="width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:rgb(var(--brand-rgb));border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4)"></div>', iconSize: [28, 28], iconAnchor: [14, 28] });
                    this.pin = L.marker(start, { draggable: true, icon, keyboard: true, title: 'Local do serviço' }).addTo(this.map);
                    this.map.on('click', (e) => this.pin.setLatLng(e.latlng));
                    // Ajusta o mapa quando o contêiner ganha tamanho (ele é criado enquanto ainda aparece na tela)
                    const map = this.map;
                    new ResizeObserver(() => { if (map.getContainer().clientWidth) { map.invalidateSize(); map.setView(map.getCenter(), map.getZoom(), { reset: true }); } }).observe(this.$refs.map);
                } catch (e) {
                    this.mapOpen = false; this.message = 'Não foi possível abrir o mapa agora. Use "Digitar endereço".'; return;
                }
            }
            this.map.invalidateSize();
        },
        usePin() {
            const { lat, lng } = this.pin.getLatLng();
            this.mapOpen = false;
            this.setPoint(lat, lng, 'map');
        },
        // Ponto escolhido: guarda e busca o endereço dele para o cliente só conferir e completar
        async setPoint(lat, lng, source) {
            this.lat = Math.round(lat * 1e7) / 1e7; this.lng = Math.round(lng * 1e7) / 1e7; this.source = source;
            if (this.pin) this.pin.setLatLng([this.lat, this.lng]);
            this.busy = true; this.message = 'Buscando o endereço deste ponto…';
            try {
                const response = await fetch(config.reverseUrl + '?' + new URLSearchParams({ lat: this.lat, lng: this.lng }), { headers: { Accept: 'application/json' } });
                const data = await response.json();
                if (response.ok) {
                    Object.entries(data.address).forEach(([name, value]) => {
                        const input = this.field(name);
                        if (input && value) { input.value = value; input.dispatchEvent(new Event('input', { bubbles: true })); }
                    });
                    if (!data.address.number) this.field('number').value = '';
                    this.message = data.address.number ? 'Local marcado. Confira o endereço abaixo.' : 'Local marcado. Confira o endereço e informe o número.';
                } else {
                    this.message = 'Local marcado. ' + (data.message || 'Preencha o endereço abaixo.');
                }
            } catch (e) {
                this.message = 'Local marcado. Preencha o endereço abaixo.';
            }
            this.busy = false; this.open = true;
            this.$nextTick(() => (this.field('number').value ? this.field('street') : this.field('number'))?.focus());
        },
    };
};
