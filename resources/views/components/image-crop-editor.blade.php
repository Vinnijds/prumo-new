@props(['title', 'hint'])
{{-- Editor de enquadramento (dentro de um x-data="logoCropper()"; JS em resources/js/image-cropper.js) --}}
<!-- Editor de enquadramento: arrastar, zoom (controle, botões, rodinha, pinça) -->
<div x-show="open" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="open && cancel()">
    <div class="absolute inset-0 bg-black/60" @click="cancel()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 text-left">
        <h3 class="text-lg font-black text-gray-900">{{ $title }}</h3>
        <p class="text-sm text-gray-500 mt-1">{{ $hint }}</p>

        <div x-ref="viewport" tabindex="0" aria-label="Área de enquadramento: arraste ou use as setas do teclado"
             class="relative mx-auto mt-5 w-full max-w-[280px] aspect-square overflow-hidden rounded-2xl select-none focus:outline-none focus:ring-2 focus:ring-brand"
             :class="dragging ? 'cursor-grabbing' : 'cursor-grab'"
             style="touch-action: none;" :style="backgroundStyle()"
             @pointerdown.prevent="down($event)" @pointermove="move($event)" @pointerup="up($event)" @pointercancel="up($event)"
             @wheel.prevent="wheel($event)" @keydown="key($event)">
            <img x-ref="cropImg" :src="src" alt="" draggable="false" class="absolute max-w-none pointer-events-none" :style="imageStyle()">
            <!-- Máscara: escurece fora do círculo -->
            <div class="absolute inset-0 rounded-full pointer-events-none ring-2 ring-white/80" style="box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.55);"></div>
        </div>

        <div class="flex items-center gap-3 mt-5">
            <button type="button" @click="setZoom(zoom / 1.2)" aria-label="Diminuir zoom"
                    class="w-9 h-9 flex-shrink-0 rounded-full border border-gray-300 text-gray-700 font-black hover:bg-gray-50">−</button>
            <input type="range" :min="minZoom()" max="4" step="0.01" :value="zoom" @input="setZoom(parseFloat($event.target.value))"
                   aria-label="Zoom" class="flex-1 accent-brand">
            <button type="button" @click="setZoom(zoom * 1.2)" aria-label="Aumentar zoom"
                    class="w-9 h-9 flex-shrink-0 rounded-full border border-gray-300 text-gray-700 font-black hover:bg-gray-50">+</button>
        </div>

        <!-- Atalhos de posição -->
        <div class="flex items-center justify-center gap-4 mt-3 text-sm font-bold">
            <button type="button" @click="center()" class="text-brand hover:underline">Centralizar</button>
            <button type="button" @click="showWhole()" class="text-brand hover:underline">Mostrar inteiro</button>
        </div>

        <!-- Fundo das áreas vazias (quando a imagem fica menor que o círculo) -->
        <div class="mt-4">
            <p class="text-xs font-bold text-gray-500 mb-2">Fundo</p>
            <div class="flex bg-gray-100 rounded-xl p-1 text-sm font-bold">
                <template x-for="option in backgrounds" :key="option.value">
                    <button type="button" @click="background = option.value"
                            class="flex-1 flex items-center justify-center gap-2 py-2 rounded-lg transition"
                            :class="background === option.value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500'">
                        <span class="w-3.5 h-3.5 rounded-full border border-gray-300" :style="option.swatch"></span>
                        <span x-text="option.label"></span>
                    </button>
                </template>
            </div>
        </div>

        <div class="flex items-center justify-end mt-5">
            <div class="flex gap-3">
                <button type="button" @click="cancel()" class="px-4 py-2.5 rounded-xl font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">Cancelar</button>
                <button type="button" @click="apply()" class="px-4 py-2.5 rounded-xl font-bold text-white bg-brand hover:bg-brand-dark transition">Aplicar</button>
            </div>
        </div>
    </div>
</div>
