{{--
    Histórico de mensagens de uma solicitação (mais antigas primeiro) e, se houver $action, o formulário para acrescentar.
    Parâmetros: $id, $title, $hint, $messages, $visibility, $action (null = só leitura), $placeholder, $empty,
    $attachmentRoute (rota que entrega os anexos nesta área: admin, profissional ou cliente)
--}}
@php($withFiles = $visibility === 'customer')
{{-- Fotos só nas atualizações para o cliente --}}
<section id="{{ $id }}" class="bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm scroll-mt-24"
         x-data="{
             lightbox: null,
             previews: [],
             pickFiles(event) {
                 this.clearPreviews();
                 const files = [...(event.target.files || [])].slice(0, {{ \App\Models\ServiceRequestAttachment::MAX_FILES }});
                 this.previews = files.map((file) => ({ name: file.name, url: URL.createObjectURL(file) }));
             },
             clearPreviews() {
                 this.previews.forEach((item) => URL.revokeObjectURL(item.url));
                 this.previews = [];
             },
             resetInput() {
                 this.clearPreviews();
                 if (this.$refs.fileInput) this.$refs.fileInput.value = '';
             }
         }"
         @keydown.escape.window="lightbox = null">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-lg font-black text-gray-900">{{ $title }}</h2>
        @if ($messages->isNotEmpty())
            <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-xs font-bold text-gray-600 tabular-nums">{{ $messages->count() }}</span>
        @endif
    </div>
    @if (!empty($hint))
        <p class="text-sm text-gray-500 mt-1">{{ $hint }}</p>
    @endif

    <ol class="mt-4 space-y-3">
        @forelse ($messages as $message)
            <li class="rounded-2xl bg-gray-50 px-4 py-3.5 border border-gray-100/80">
                <p class="text-xs font-bold text-gray-500">
                    {{ $message->author?->name ?? 'Conta removida' }} · <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y \à\s H:i') }}</time>
                </p>
                @if ($message->body !== '')
                    <p class="text-sm text-gray-900 mt-1.5 whitespace-pre-line break-words leading-relaxed">{{ $message->body }}</p>
                @endif
                @if ($withFiles && $message->attachments->isNotEmpty())
                    <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach ($message->attachments as $file)
                            @php($url = route($attachmentRoute, $file))
                            @php($caption = ($message->author?->name ?? 'Equipe') . ' · ' . $message->created_at->format('d/m/Y \à\s H:i'))
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               @click.prevent="lightbox = { url: @js($url), caption: @js($caption) }"
                               aria-label="Ampliar foto"
                               class="group relative block overflow-hidden rounded-2xl bg-gray-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                <img src="{{ $url }}" alt="Foto enviada por {{ $message->author?->name ?? 'equipe' }}" loading="lazy"
                                     class="w-full aspect-square object-cover transition-transform duration-300 group-hover:scale-105">
                                <span class="pointer-events-none absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors flex items-end justify-end p-2" aria-hidden="true">
                                    <span class="w-7 h-7 rounded-full bg-white/90 text-gray-900 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow-sm">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/></svg>
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </li>
        @empty
            <li class="text-sm text-gray-500 rounded-2xl border border-dashed border-gray-200 px-4 py-4 text-center">{{ $empty }}</li>
        @endforelse
    </ol>

    @if ($action)
        <form method="POST" action="{{ $action }}" class="mt-4 space-y-3" @if ($withFiles) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="visibility" value="{{ $visibility }}">
            <label for="{{ $id }}-body" class="sr-only">{{ $title }}</label>
            <textarea id="{{ $id }}-body" name="body" rows="3" maxlength="2000" @unless ($withFiles) required @endunless placeholder="{{ $placeholder }}"
                      class="w-full rounded-2xl border-gray-300 focus:border-brand focus:ring-brand text-sm">{{ old('visibility') === $visibility ? old('body') : '' }}</textarea>
            @if ($withFiles)
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-700">
                        Fotos <span class="font-normal text-gray-500">(opcional, até {{ \App\Models\ServiceRequestAttachment::MAX_FILES }}, cada uma até 8 MB; apagadas {{ \App\Models\ServiceRequestAttachment::KEEP_DAYS }} dias depois de o serviço ser concluído)</span>
                        <input type="file" x-ref="fileInput" @change="pickFiles($event)" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp"
                               class="mt-1.5 block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-gray-100 file:font-bold file:text-gray-900 hover:file:bg-gray-200 file:cursor-pointer file:transition">
                    </label>
                    <div x-show="previews.length" x-cloak class="rounded-2xl bg-gray-50 p-3 border border-gray-100">
                        <div class="flex items-center justify-between text-xs font-bold text-gray-600 mb-2">
                            <span x-text="previews.length === 1 ? '1 foto pronta para envio' : previews.length + ' fotos prontas para envio'"></span>
                            <button type="button" @click="resetInput()" class="text-red-600 hover:underline">Remover seleção</button>
                        </div>
                        <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                            <template x-for="(item, idx) in previews" :key="idx">
                                <img :src="item.url" :alt="item.name" class="w-full aspect-square object-cover rounded-xl border border-gray-200">
                            </template>
                        </div>
                    </div>
                </div>
            @endif
            @if (old('visibility') === $visibility)
                <x-input-error :messages="$errors->get('body')" />
                <x-input-error :messages="$errors->get('attachments')" />
                @foreach ($errors->get('attachments.*') as $fileErrors)
                    <x-input-error :messages="$fileErrors" />
                @endforeach
            @endif
            <button class="min-h-[44px] px-5 rounded-full bg-gray-900 hover:bg-gray-800 text-white font-bold text-sm shadow-sm">{{ $visibility === 'internal' ? 'Registrar anotação' : 'Publicar para o cliente' }}</button>
        </form>
    @endif

    {{-- Lightbox interativo para ampliar fotos sem sair da página --}}
    <template x-if="lightbox">
        <div x-transition.opacity class="fixed inset-0 z-[85] flex items-center justify-center p-4 sm:p-8" role="dialog" aria-modal="true" aria-label="Visualização da foto">
            <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="lightbox = null"></div>
            <div class="relative z-10 max-w-4xl w-full flex flex-col items-center">
                <div class="w-full flex items-center justify-between gap-3 mb-3 text-white">
                    <p class="text-sm font-bold truncate" x-text="lightbox.caption"></p>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="lightbox.url" target="_blank" rel="noopener" class="px-3.5 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-xs font-bold text-white transition">Abrir original</a>
                        <button type="button" @click="lightbox = null" class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" aria-label="Fechar foto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
                <img :src="lightbox.url" :alt="lightbox.caption" class="max-h-[78vh] w-auto rounded-3xl shadow-2xl object-contain bg-black/30">
            </div>
        </div>
    </template>
</section>
