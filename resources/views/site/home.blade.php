{{--
    Site institucional da empresa. Todo o conteúdo vem do cadastro (Personalização, Configurações,
    Serviços e Área de atendimento): sem textos comerciais próprios.
--}}
@php
    $phoneDigits = $business->phone ? preg_replace('/[^0-9+]/', '', $business->phone) : null;
    $phoneLabel = $business->phone ? \App\Support\Phone::format($business->phone) : null;
@endphp
<x-guest-layout>
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 bg-white px-4 py-2 rounded-lg font-bold">Pular para o conteúdo</a>

    <header class="site-head text-gray-900 border-b border-gray-200">
        <nav class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between gap-4" aria-label="Principal">
            <a href="{{ url('/') }}" class="flex items-center gap-3 min-w-0 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900">
                @if ($brand->logoUrl)
                    <img src="{{ $brand->logoUrl }}" alt="Logotipo de {{ $brand->name }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                @else
                    <span class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center shrink-0"><x-business-icon class="w-6 h-6" /></span>
                @endif
                <span class="font-bold text-base leading-tight truncate">{{ $brand->name }}</span>
            </a>
            <div class="shrink-0">
                <a href="{{ route('app.login') }}" class="inline-flex items-center min-h-[44px] px-4 rounded-xl font-bold text-sm bg-gray-900 text-white hover:bg-gray-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">Entrar</a>
            </div>
        </nav>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 grid md:grid-cols-[1fr_1.1fr] items-center gap-10 pt-6 pb-10 md:py-16">
            <div class="pt-4 md:pt-0">
                <h1 class="font-display font-extrabold text-5xl sm:text-6xl lg:text-7xl leading-[0.98] tracking-tight text-balance">{{ $brand->name }}</h1>
                <p class="mt-5 text-lg sm:text-xl font-semibold text-gray-700 max-w-md">Instalação e serviços de energia solar.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('app.login') }}" class="inline-flex items-center min-h-[48px] px-6 rounded-xl font-bold bg-brand text-white shadow-sm hover:bg-brand-dark transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">Solicitar visita técnica</a>
                    @if ($phoneDigits)
                        <a href="tel:{{ $phoneDigits }}" class="inline-flex items-center min-h-[48px] px-6 rounded-xl font-bold border-2 border-gray-900 text-gray-900 hover:bg-white/60 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">Ligar: {{ $phoneLabel }}</a>
                    @endif
                </div>
            </div>

            <div class="mx-auto w-full max-w-md md:max-w-none">
                <div class="site-photo" role="img" aria-label="Fileiras de painéis fotovoltaicos sob céu aberto"></div>
            </div>
        </div>
    </header>

    <main id="conteudo" class="bg-gray-50">
        {{-- Serviços: lista com a duração (em dias de trabalho) em destaque à direita --}}
        <section aria-labelledby="servicos" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24 grid md:grid-cols-[16rem_1fr] gap-8 md:gap-12">
            <div>
                <h2 id="servicos" class="font-display font-extrabold text-4xl leading-none">Serviços</h2>
                <p class="mt-3 text-gray-600 max-w-xs">A duração é contada em dias de trabalho.</p>
            </div>
            @if ($services->isEmpty())
                <p class="text-gray-600">Nenhum serviço cadastrado no momento.</p>
            @else
                <ul class="divide-y divide-gray-200 border-y border-gray-200">
                    @foreach ($services as $service)
                        <li class="py-5 flex items-start gap-4">
                            <span class="w-11 h-11 rounded-full bg-brand-soft text-brand flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="{{ $icons[$service->id] ?? '' }}"></path></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold text-lg text-gray-900">{{ $service->name }}</h3>
                                @if ($service->description)
                                    <p class="mt-1 text-gray-600 max-w-prose">{{ $service->description }}</p>
                                @endif
                            </div>
                            <p class="font-display font-bold text-2xl leading-tight text-gray-900 text-right shrink-0 w-24 sm:w-32">
                                <span class="sr-only">Duração prevista: </span>{{ \App\Models\Visit::durationLabel((int) $service->duration_days) }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Como pedir: uma sequência real, como linha do tempo --}}
        <section aria-labelledby="como-funciona" class="bg-white border-y border-gray-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24">
                <h2 id="como-funciona" class="font-display font-extrabold text-4xl leading-none">Como pedir um serviço</h2>
                <ol class="mt-10 grid gap-8 md:grid-cols-3 md:gap-10 relative">
                    @foreach ([
                        ['Solicite pelo app', 'Entre com o seu telefone, escolha o serviço, informe o endereço e, se quiser, os dias de preferência.'],
                        ['A empresa analisa', 'A solicitação é aceita ou recusada; um instalador da equipe marca o dia da visita.'],
                        ['Acompanhe pelo app', 'Veja a situação, a próxima visita, o responsável e as atualizações com fotos até a conclusão.'],
                    ] as $i => [$title, $text])
                        <li class="relative pl-14 md:pl-0 md:pt-14">
                            <span class="absolute left-0 top-0 w-10 h-10 rounded-full bg-gray-900 text-white font-display font-extrabold text-xl flex items-center justify-center" aria-hidden="true">{{ $i + 1 }}</span>
                            @unless ($loop->last)
                                <span class="hidden md:block absolute top-5 left-12 right-[-2.5rem] h-0.5 bg-gray-200" aria-hidden="true"></span>
                                <span class="md:hidden absolute left-5 top-12 bottom-[-2rem] w-0.5 bg-gray-200" aria-hidden="true"></span>
                            @endunless
                            <h3 class="font-bold text-lg text-gray-900">{{ $title }}</h3>
                            <p class="mt-1 text-gray-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
                <a href="{{ route('app.login') }}" class="mt-12 inline-flex items-center min-h-[48px] px-6 rounded-xl font-bold bg-brand text-white shadow-sm hover:bg-brand-dark transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">Solicitar visita técnica</a>
            </div>
        </section>

        {{-- Onde atendemos e contato --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24 grid gap-12 md:grid-cols-2">
            <div aria-labelledby="area">
                <h2 id="area" class="font-display font-extrabold text-4xl leading-none">Onde atendemos</h2>
                @if ($areas->isEmpty())
                    <p class="mt-4 text-gray-600 max-w-sm">Ao solicitar a visita, o app confere se o seu endereço está na área de atendimento.</p>
                @else
                    <ul class="mt-6 flex flex-wrap gap-2">
                        @foreach ($areas as $area)
                            <li class="px-4 py-2 rounded-full bg-white border border-gray-200 font-semibold text-gray-800">{{ $area->label }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div aria-labelledby="contato">
                <h2 id="contato" class="font-display font-extrabold text-4xl leading-none">Contato</h2>
                @if ($business->phone || $business->email || $business->address)
                    <dl class="mt-6 space-y-5">
                        @if ($business->phone)
                            <div><dt class="text-sm font-semibold text-gray-500">Telefone</dt><dd><a href="tel:{{ $phoneDigits }}" class="text-lg font-bold text-gray-900 underline decoration-brand decoration-2 underline-offset-4 hover:decoration-gray-900">{{ $phoneLabel }}</a></dd></div>
                        @endif
                        @if ($business->email)
                            <div><dt class="text-sm font-semibold text-gray-500">E-mail</dt><dd><a href="mailto:{{ $business->email }}" class="text-lg font-bold text-gray-900 underline decoration-brand decoration-2 underline-offset-4 hover:decoration-gray-900 break-all">{{ $business->email }}</a></dd></div>
                        @endif
                        @if ($business->address)
                            <div><dt class="text-sm font-semibold text-gray-500">Endereço</dt><dd class="text-lg font-bold text-gray-900">{{ $business->address }}</dd></div>
                        @endif
                    </dl>
                @else
                    <p class="mt-4 text-gray-600 max-w-sm">Fale com a empresa pelo app depois de entrar com o seu telefone.</p>
                @endif
            </div>
        </section>
    </main>

    {{-- Rodapé: acesso aos ambientes --}}
    <footer class="bg-gray-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <p class="font-bold">© {{ now()->year }} {{ $brand->name }}</p>
            <nav aria-label="Acessos" class="flex flex-wrap gap-x-2 gap-y-1">
                <a href="{{ route('app.login') }}" class="inline-flex items-center min-h-[44px] px-3 rounded-lg font-semibold text-gray-200 hover:text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Área do cliente</a>
                <a href="{{ route('app.professional.login.page') }}" class="inline-flex items-center min-h-[44px] px-3 rounded-lg font-semibold text-gray-200 hover:text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Área do instalador</a>
                <a href="{{ $adminLoginUrl }}" class="inline-flex items-center min-h-[44px] px-3 rounded-lg font-semibold text-gray-200 hover:text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Administração</a>
            </nav>
        </div>
    </footer>
</x-guest-layout>
