{{--
    Histórico de mensagens de uma solicitação (mais antigas primeiro) e, se houver $action, o formulário para acrescentar.
    Parâmetros: $id, $title, $hint, $messages, $visibility, $action (null = só leitura), $placeholder, $empty,
    $attachmentRoute (rota que entrega os anexos nesta área: admin, profissional ou cliente)
--}}
@php($withFiles = $visibility === 'customer')
{{-- Fotos só nas atualizações para o cliente --}}
<section id="{{ $id }}" class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm scroll-mt-6">
    <h2 class="text-lg font-black text-gray-900">{{ $title }}</h2>
    @if (!empty($hint))
        <p class="text-sm text-gray-500 mt-1">{{ $hint }}</p>
    @endif

    <ol class="mt-4 space-y-3">
        @forelse ($messages as $message)
            <li class="rounded-2xl bg-gray-50 px-4 py-3">
                <p class="text-xs font-bold text-gray-500">
                    {{ $message->author?->name ?? 'Conta removida' }} · <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y \à\s H:i') }}</time>
                </p>
                @if ($message->body !== '')
                    <p class="text-sm text-gray-900 mt-1 whitespace-pre-line break-words">{{ $message->body }}</p>
                @endif
                @if ($withFiles && $message->attachments->isNotEmpty())
                    <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach ($message->attachments as $file)
                            @php($url = route($attachmentRoute, $file))
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Abrir foto em tamanho real">
                                <img src="{{ $url }}" alt="Foto enviada por {{ $message->author?->name ?? 'equipe' }}" loading="lazy" class="w-full aspect-square object-cover rounded-xl bg-gray-200">
                            </a>
                        @endforeach
                    </div>
                @endif
            </li>
        @empty
            <li class="text-sm text-gray-500">{{ $empty }}</li>
        @endforelse
    </ol>

    @if ($action)
        <form method="POST" action="{{ $action }}" class="mt-4 space-y-2" @if ($withFiles) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="visibility" value="{{ $visibility }}">
            <label for="{{ $id }}-body" class="sr-only">{{ $title }}</label>
            <textarea id="{{ $id }}-body" name="body" rows="3" maxlength="2000" @unless ($withFiles) required @endunless placeholder="{{ $placeholder }}"
                      class="w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand text-sm">{{ old('visibility') === $visibility ? old('body') : '' }}</textarea>
            @if ($withFiles)
                <label class="block text-sm font-bold text-gray-700">
                    Fotos <span class="font-normal text-gray-500">(opcional, até {{ \App\Models\ServiceRequestAttachment::MAX_FILES }}, cada uma até 8 MB; apagadas {{ \App\Models\ServiceRequestAttachment::KEEP_DAYS }} dias depois de o serviço ser concluído)</span>
                    <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-gray-100 file:font-bold file:text-gray-900">
                </label>
            @endif
            @if (old('visibility') === $visibility)
                <x-input-error :messages="$errors->get('body')" />
                <x-input-error :messages="$errors->get('attachments')" />
                @foreach ($errors->get('attachments.*') as $fileErrors)
                    <x-input-error :messages="$fileErrors" />
                @endforeach
            @endif
            <button class="min-h-[44px] px-4 rounded-xl bg-gray-900 text-white font-bold text-sm">{{ $visibility === 'internal' ? 'Registrar anotação' : 'Publicar para o cliente' }}</button>
        </form>
    @endif
</section>
