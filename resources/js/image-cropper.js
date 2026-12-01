// Editor de enquadramento de imagem redonda (logotipo da empresa, foto do profissional):
// arrastar, zoom e recorte em 512x512 no navegador.
// Usa logoPreview / logoFileName / logoError do escopo pai do Alpine.
window.logoCropper = function logoCropper() {
    const OUTPUT = 512;          // lado do arquivo gerado (px)
    const MAX_ZOOM = 4;
    const MAX_SOURCE_MB = 15;    // a imagem final é pequena; a original pode ser grande
    const pointers = {};         // ponteiros ativos (mouse/dedos), fora do estado reativo
    let gesture = null;          // arraste ou pinça em andamento
    let fromFile = false;        // aberto ao escolher um arquivo (cancelar descarta a escolha)
    let applied = false;

    return {
        open: false,
        src: null,
        type: 'image/png',
        name: 'logo',
        natW: 1, natH: 1,        // tamanho original da imagem
        content: { x: 0, y: 0, w: 1, h: 1 }, // área do desenho dentro da imagem
        size: 280,               // lado da área de enquadramento (px), lido ao abrir
        zoom: 1,
        x: 0, y: 0,              // deslocamento do centro da imagem em relação ao centro do círculo
        dragging: false,
        background: 'transparent',
        backgrounds: [
            { value: 'transparent', label: 'Transparente', swatch: 'background: repeating-conic-gradient(#d1d5db 0% 25%, #ffffff 0% 50%) 0 0 / 6px 6px;' },
            { value: '#ffffff', label: 'Branco', swatch: 'background: #ffffff;' },
            { value: '#000000', label: 'Preto', swatch: 'background: #000000;' },
        ],

        // ---- Abertura ----

        openFromFile(event) {
            const file = event.target.files[0];
            this.logoError = '';
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                this.logoError = 'Formato inválido. Use JPG, PNG ou WEBP.';
                event.target.value = '';
                return;
            }
            if (file.size > MAX_SOURCE_MB * 1024 * 1024) {
                this.logoError = `Imagem muito grande (máximo ${MAX_SOURCE_MB} MB).`;
                event.target.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => this.load(e.target.result, file.type, file.name, true);
            reader.readAsDataURL(file);
        },

        openFromUrl(url) {
            this.logoError = '';
            this.load(url, 'image/png', 'logo.png', false);
        },

        load(src, type, name, isFile) {
            const image = new Image();
            image.onload = () => {
                fromFile = isFile;
                applied = false;
                this.src = src;
                this.type = type;
                this.name = name.replace(/\.[^.]+$/, '') || 'logo';
                this.natW = image.naturalWidth;
                this.natH = image.naturalHeight;
                this.content = this.detectContent(image);
                // Logos (PNG/WEBP) começam com o desenho inteiro e centralizado no círculo;
                // fotos (JPG) começam preenchendo o círculo
                const isPhoto = type === 'image/jpeg';
                this.background = isPhoto ? '#ffffff' : 'transparent';
                this.zoom = isPhoto ? 1 : this.fitZoom();
                this.x = 0;
                this.y = 0;
                this.open = true;
                this.$nextTick(() => {
                    this.size = this.$refs.viewport.clientWidth || 280;
                    if (!isPhoto) this.center();
                    this.$refs.viewport.focus();
                });
            };
            image.onerror = () => {
                this.logoError = 'Não foi possível abrir esta imagem.';
            };
            image.src = src;
        },

        // ---- Geometria ----

        // Escala de referência (zoom 1): a imagem cobre todo o quadrado
        baseScale() {
            return Math.max(this.size / this.natW, this.size / this.natH);
        },

        // Área do desenho (pixels visíveis) dentro da imagem. Em imagens com fundo transparente,
        // o desenho nem sempre está no centro do arquivo: centralizar usa esta área.
        detectContent(image) {
            const full = { x: 0, y: 0, w: image.naturalWidth, h: image.naturalHeight };
            try {
                const ratio = Math.min(1, 256 / Math.max(full.w, full.h));
                const w = Math.max(1, Math.round(full.w * ratio));
                const h = Math.max(1, Math.round(full.h * ratio));
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(image, 0, 0, w, h);
                const data = ctx.getImageData(0, 0, w, h).data;

                let minX = w, minY = h, maxX = -1, maxY = -1, transparent = false;
                for (let i = 0; i < data.length; i += 4) {
                    if (data[i + 3] < 10) { transparent = true; continue; }
                    const p = i / 4, x = p % w, y = (p - x) / w;
                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                }
                if (!transparent || maxX < 0) return full; // imagem opaca (ex: foto): usa a imagem toda

                return { x: minX / ratio, y: minY / ratio, w: (maxX - minX + 1) / ratio, h: (maxY - minY + 1) / ratio };
            } catch (e) {
                return full;
            }
        },

        // Zoom em que o desenho inteiro cabe dentro do círculo (a diagonal cabe no diâmetro)
        fitZoom() {
            return Math.min(this.natW, this.natH) / Math.hypot(this.content.w, this.content.h);
        },

        // Pode diminuir até metade de "imagem inteira no círculo"
        minZoom() {
            const wholeImage = Math.min(this.natW, this.natH) / Math.hypot(this.natW, this.natH);
            return Math.min(wholeImage, this.fitZoom()) * 0.5;
        },

        // Fundo da área de edição: xadrez = transparente
        backgroundStyle() {
            return this.background === 'transparent'
                ? 'background: repeating-conic-gradient(#e5e7eb 0% 25%, #ffffff 0% 50%) 0 0 / 16px 16px;'
                : `background: ${this.background};`;
        },

        scale() {
            return this.baseScale() * this.zoom;
        },

        // Posição e tamanho da imagem dentro da área (px)
        rect() {
            const w = this.natW * this.scale();
            const h = this.natH * this.scale();
            return { w, h, left: this.size / 2 + this.x - w / 2, top: this.size / 2 + this.y - h / 2 };
        },

        imageStyle() {
            const r = this.rect();
            return `width:${r.w}px;height:${r.h}px;left:${r.left}px;top:${r.top}px;`;
        },

        // Limites do arraste: maior que o quadrado → continua cobrindo; menor → fica dentro dele
        clamp() {
            const r = this.rect();
            const maxX = Math.abs(r.w - this.size) / 2;
            const maxY = Math.abs(r.h - this.size) / 2;
            this.x = Math.min(maxX, Math.max(-maxX, this.x));
            this.y = Math.min(maxY, Math.max(-maxY, this.y));
        },

        // Zoom mantendo fixo o ponto sob o cursor/dedos (fx, fy relativos ao centro)
        setZoom(value, fx = 0, fy = 0) {
            const next = Math.min(MAX_ZOOM, Math.max(this.minZoom(), value));
            const ratio = next / this.zoom;
            this.x = fx - (fx - this.x) * ratio;
            this.y = fy - (fy - this.y) * ratio;
            this.zoom = next;
            this.clamp();
        },

        // Centraliza o desenho (não a caixa da imagem), mantendo o zoom atual
        center() {
            const s = this.scale();
            this.x = -(this.content.x + this.content.w / 2 - this.natW / 2) * s;
            this.y = -(this.content.y + this.content.h / 2 - this.natH / 2) * s;
            this.clamp();
        },

        // Desenho inteiro dentro do círculo, centralizado
        showWhole() {
            this.zoom = this.fitZoom();
            this.center();
        },

        // Ponto do evento relativo ao centro da área
        local(event) {
            const box = this.$refs.viewport.getBoundingClientRect();
            return { x: event.clientX - box.left - box.width / 2, y: event.clientY - box.top - box.height / 2 };
        },

        // ---- Arrastar e pinça ----

        down(event) {
            this.$refs.viewport.setPointerCapture(event.pointerId);
            pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            this.startGesture();
        },

        move(event) {
            if (!pointers[event.pointerId]) return;
            pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            const list = Object.values(pointers);

            if (list.length >= 2 && gesture?.type === 'pinch') {
                const [a, b] = list;
                const distance = Math.hypot(a.x - b.x, a.y - b.y);
                const middle = this.local({ clientX: (a.x + b.x) / 2, clientY: (a.y + b.y) / 2 });
                this.setZoom(gesture.zoom * distance / gesture.distance, middle.x, middle.y);
            } else if (list.length === 1 && gesture?.type === 'drag') {
                this.x = gesture.x + (list[0].x - gesture.px);
                this.y = gesture.y + (list[0].y - gesture.py);
                this.clamp();
            }
        },

        up(event) {
            delete pointers[event.pointerId];
            this.startGesture();
        },

        startGesture() {
            const list = Object.values(pointers);
            this.dragging = list.length > 0;
            if (list.length >= 2) {
                const [a, b] = list;
                gesture = { type: 'pinch', distance: Math.hypot(a.x - b.x, a.y - b.y) || 1, zoom: this.zoom };
            } else if (list.length === 1) {
                gesture = { type: 'drag', px: list[0].x, py: list[0].y, x: this.x, y: this.y };
            } else {
                gesture = null;
            }
        },

        wheel(event) {
            const point = this.local(event);
            this.setZoom(this.zoom * (event.deltaY < 0 ? 1.1 : 1 / 1.1), point.x, point.y);
        },

        key(event) {
            const step = event.shiftKey ? 20 : 5;
            const moves = { ArrowLeft: [step, 0], ArrowRight: [-step, 0], ArrowUp: [0, step], ArrowDown: [0, -step] };
            if (moves[event.key]) {
                event.preventDefault();
                this.x += moves[event.key][0];
                this.y += moves[event.key][1];
                this.clamp();
            } else if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                this.setZoom(this.zoom * 1.1);
            } else if (event.key === '-') {
                event.preventDefault();
                this.setZoom(this.zoom / 1.1);
            }
        },

        // ---- Finalizar ----

        apply() {
            const canvas = document.createElement('canvas');
            canvas.width = OUTPUT;
            canvas.height = OUTPUT;
            const ctx = canvas.getContext('2d');
            // Transparente → PNG (mantém transparência); com cor de fundo → JPG se a origem era JPG
            const transparent = this.background === 'transparent';
            const outputType = !transparent && this.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';

            if (!transparent) {
                ctx.fillStyle = this.background;
                ctx.fillRect(0, 0, OUTPUT, OUTPUT);
            }
            ctx.imageSmoothingQuality = 'high';
            const ratio = OUTPUT / this.size;
            const r = this.rect();
            ctx.drawImage(this.$refs.cropImg, r.left * ratio, r.top * ratio, r.w * ratio, r.h * ratio);

            canvas.toBlob((blob) => {
                if (!blob) {
                    this.logoError = 'Não foi possível gerar a imagem ajustada.';
                    return;
                }
                const fileName = `${this.name}-ajustado.${outputType === 'image/png' ? 'png' : 'jpg'}`;
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], fileName, { type: outputType }));
                this.$refs.fileInput.files = transfer.files;

                this.logoPreview = canvas.toDataURL(outputType, 0.92);
                this.logoFileName = fileName;
                applied = true;
                this.open = false;
            }, outputType, 0.92);
        },

        cancel() {
            // Arquivo recém-escolhido e não aplicado: não envia a imagem sem ajuste
            if (fromFile && !applied) {
                this.$refs.fileInput.value = '';
            }
            this.open = false;
        },
    };
};
