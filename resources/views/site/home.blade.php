{{--
    Site institucional da empresa. Todo o conteúdo vem do cadastro (Personalização, Configurações,
    Serviços e Área de atendimento): sem textos comerciais próprios.
--}}
@php
    $phoneDigits = $business->phone ? preg_replace('/[^0-9+]/', '', $business->phone) : null;
    $phoneLabel = $business->phone ? \App\Support\Phone::format($business->phone) : null;
@endphp
<x-guest-layout>
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 bg-white px-4 py-2 rounded-full font-bold shadow-md">Pular para o conteúdo</a>

    <div class="sticky top-0 z-30 bg-white/85 backdrop-blur-md border-b border-gray-200/80">
        <nav class="max-w-6xl mx-auto px-4 sm:px-6 h-18 py-3 flex items-center justify-between gap-4" aria-label="Principal">
            <a href="{{ url('/') }}" class="flex items-center gap-3 min-w-0 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                @if ($brand->logoUrl)
                    <img src="{{ $brand->logoUrl }}" alt="Logotipo de {{ $brand->name }}" class="w-10 h-10 rounded-full object-cover shrink-0 shadow-sm">
                @else
                    <span class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center shrink-0 shadow-sm"><x-business-icon class="w-6 h-6" /></span>
                @endif
                <span class="font-bold text-base leading-tight truncate text-gray-900">{{ $brand->name }}</span>
            </a>

            <div class="hidden md:flex items-center gap-1 bg-gray-100/80 p-1 rounded-full border border-gray-200/70">
                <a href="#servicos" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-white transition">Serviços</a>
                <a href="#como-funciona" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-white transition">Como pedir</a>
                <a href="#area" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-white transition">Onde atendemos</a>
                <a href="#contato" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-white transition">Contato</a>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                <a href="{{ route('app.login') }}" class="inline-flex items-center min-h-[42px] px-5 rounded-full font-bold text-sm bg-gray-900 text-white hover:bg-gray-800 shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">Entrar</a>
            </div>
        </nav>
    </div>

    <header class="site-head text-gray-900 border-b border-gray-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 grid md:grid-cols-[1fr_1.1fr] items-center gap-10 pt-10 pb-14 md:py-20">
            <div>
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-gray-200/80 shadow-sm text-xs font-bold text-gray-700 mb-5">
                    <span class="w-2 h-2 rounded-full bg-brand" aria-hidden="true"></span>
                    Energia solar
                </span>
                <h1 class="font-display font-extrabold text-5xl sm:text-6xl lg:text-7xl leading-[0.98] tracking-tight text-balance">{{ $brand->name }}</h1>
                <p class="mt-5 text-lg sm:text-xl font-medium text-gray-600 max-w-md leading-relaxed">Instalação e serviços de energia solar com solicitação e acompanhamento pelo aplicativo.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('app.login') }}" class="group inline-flex items-center gap-2.5 min-h-[50px] px-7 rounded-full font-bold bg-brand text-white shadow-md hover:bg-brand-dark transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">
                        <span>Solicitar visita técnica</span>
                        <span class="link-arrow" aria-hidden="true"></span>
                    </a>
                    @if ($phoneDigits)
                        <a href="tel:{{ $phoneDigits }}" class="inline-flex items-center gap-2 min-h-[50px] px-6 rounded-full font-bold border border-gray-300 bg-white text-gray-900 hover:border-gray-900 shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">
                            <svg class="w-4 h-4 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            Ligar: {{ $phoneLabel }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="mx-auto w-full max-w-md md:max-w-none relative">
                <div class="site-photo" role="img" aria-label="Fileiras de painéis fotovoltaicos sob céu aberto"></div>
                @if ($services->isNotEmpty() || $areas->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mt-4 sm:mt-0 sm:absolute sm:bottom-4 sm:left-4 sm:right-4">
                        @if ($services->isNotEmpty())
                            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/95 backdrop-blur-sm text-xs font-bold text-gray-900 shadow-md">
                                <span class="w-2 h-2 rounded-full bg-brand" aria-hidden="true"></span>
                                {{ $services->count() }} {{ $services->count() === 1 ? 'serviço disponível' : 'serviços disponíveis' }}
                            </span>
                        @endif
                        @if ($areas->isNotEmpty())
                            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/95 backdrop-blur-sm text-xs font-bold text-gray-900 shadow-md">
                                <svg class="w-3.5 h-3.5 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $areas->count() }} {{ $areas->count() === 1 ? 'município atendido' : 'municípios atendidos' }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main id="conteudo" class="bg-gray-50">
        {{-- Serviços: cartões interativos com duração em destaque --}}
        <section aria-labelledby="servicos" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24 grid md:grid-cols-[16rem_1fr] gap-8 md:gap-12 scroll-mt-20">
            <div>
                <h2 id="servicos" class="font-display font-extrabold text-4xl leading-none scroll-mt-24">Serviços</h2>
                <p class="mt-3 text-gray-600 max-w-xs leading-relaxed">A duração prevista é contada em dias de trabalho.</p>
            </div>
            @if ($services->isEmpty())
                <p class="text-gray-600">Nenhum serviço cadastrado no momento.</p>
            @else
                <ul class="space-y-3.5">
                    @foreach ($services as $service)
                        <li>
                            <a href="{{ route('app.login') }}" class="interactive-card group flex items-start sm:items-center gap-4 bg-white rounded-3xl p-5 sm:p-6 border border-gray-200/80 shadow-sm">
                                <span class="w-12 h-12 rounded-2xl bg-brand-soft text-brand flex items-center justify-center shrink-0 transition-transform group-hover:scale-105">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $icons[$service->id] ?? '' }}"></path></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold text-lg text-gray-900 group-hover:text-brand transition-colors">{{ $service->name }}</h3>
                                    @if ($service->description)
                                        <p class="mt-1 text-sm sm:text-base text-gray-600 max-w-prose">{{ $service->description }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-col items-end gap-1.5 shrink-0">
                                    <span class="px-3.5 py-1.5 rounded-full bg-gray-100 text-gray-900 font-display font-bold text-sm sm:text-base whitespace-nowrap">
                                        <span class="sr-only">Duração prevista: </span>{{ \App\Models\Visit::durationLabel((int) $service->duration_days) }}
                                    </span>
                                    <span class="text-xs font-bold text-brand opacity-0 group-hover:opacity-100 transition-opacity hidden sm:inline">Solicitar →</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Como pedir: linha do tempo em cartões arredondados --}}
        <section aria-labelledby="como-funciona" class="bg-white border-y border-gray-200/80">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <h2 id="como-funciona" class="font-display font-extrabold text-4xl leading-none scroll-mt-24">Como pedir um serviço</h2>
                    <a href="{{ route('app.login') }}" class="inline-flex items-center gap-2 self-start sm:self-auto text-sm font-bold text-brand hover:underline">
                        Começar agora <span class="link-arrow" aria-hidden="true"></span>
                    </a>
                </div>
                <ol class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach ([
                        ['Solicite pelo app', 'Entre com o seu telefone, escolha o serviço, informe o endereço e, se quiser, os dias de preferência.'],
                        ['A empresa analisa', 'A solicitação é aceita ou recusada; um instalador da equipe marca o dia da visita.'],
                        ['Acompanhe pelo app', 'Veja a situação, a próxima visita, o responsável e as atualizações com fotos até a conclusão.'],
                    ] as $i => [$title, $text])
                        <li class="rounded-3xl bg-gray-50/90 border border-gray-200/70 p-6 sm:p-7 flex flex-col">
                            <span class="w-11 h-11 rounded-2xl bg-gray-900 text-white font-display font-extrabold text-lg flex items-center justify-center mb-5 shadow-sm" aria-hidden="true">{{ $i + 1 }}</span>
                            <h3 class="font-bold text-lg text-gray-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm sm:text-base text-gray-600 leading-relaxed">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Onde atendemos e contato --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-16 md:py-24 grid gap-6 md:grid-cols-2">
            <div aria-labelledby="area" class="bg-white rounded-3xl border border-gray-200/80 shadow-sm p-7 sm:p-9">
                <h2 id="area" class="font-display font-extrabold text-3xl sm:text-4xl leading-none scroll-mt-24">Onde atendemos</h2>
                @if ($areas->isEmpty())
                    <p class="mt-4 text-gray-600 max-w-sm leading-relaxed">Ao solicitar a visita, o app confere se o seu endereço está na área de atendimento.</p>
                @else
                    <ul class="mt-6 flex flex-wrap gap-2.5">
                        @foreach ($areas as $area)
                            <li class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gray-50 border border-gray-200/80 font-semibold text-sm text-gray-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-brand" aria-hidden="true"></span>
                                {{ $area->label }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div aria-labelledby="contato" class="bg-white rounded-3xl border border-gray-200/80 shadow-sm p-7 sm:p-9">
                <h2 id="contato" class="font-display font-extrabold text-3xl sm:text-4xl leading-none scroll-mt-24">Contato</h2>
                @if ($business->phone || $business->email || $business->address)
                    <dl class="mt-6 space-y-5">
                        @if ($business->phone)
                            <div><dt class="text-xs font-bold uppercase tracking-wider text-gray-500">Telefone</dt><dd class="mt-1"><a href="tel:{{ $phoneDigits }}" class="text-lg font-bold text-gray-900 underline decoration-brand decoration-2 underline-offset-4 hover:decoration-gray-900">{{ $phoneLabel }}</a></dd></div>
                        @endif
                        @if ($business->email)
                            <div><dt class="text-xs font-bold uppercase tracking-wider text-gray-500">E-mail</dt><dd class="mt-1"><a href="mailto:{{ $business->email }}" class="text-lg font-bold text-gray-900 underline decoration-brand decoration-2 underline-offset-4 hover:decoration-gray-900 break-all">{{ $business->email }}</a></dd></div>
                        @endif
                        @if ($business->address)
                            <div><dt class="text-xs font-bold uppercase tracking-wider text-gray-500">Endereço</dt><dd class="mt-1 text-lg font-bold text-gray-900">{{ $business->address }}</dd></div>
                        @endif
                    </dl>
                @else
                    <p class="mt-4 text-gray-600 max-w-sm leading-relaxed">Fale com a empresa pelo app depois de entrar com o seu telefone.</p>
                @endif
            </div>
        </section>
    </main>

    {{-- Rodapé: acesso aos ambientes --}}
    <footer class="bg-gray-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-brand/20 text-brand-soft flex items-center justify-center shrink-0"><x-business-icon class="w-5 h-5" /></span>
                <p class="font-bold">© {{ now()->year }} {{ $brand->name }}</p>
            </div>
            <nav aria-label="Acessos" class="flex flex-wrap gap-2">
                <a href="{{ route('app.login') }}" class="inline-flex items-center min-h-[42px] px-4 rounded-full text-sm font-semibold text-gray-200 bg-white/5 hover:text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Área do cliente</a>
                <a href="{{ route('app.professional.login.page') }}" class="inline-flex items-center min-h-[42px] px-4 rounded-full text-sm font-semibold text-gray-200 bg-white/5 hover:text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Área do instalador</a>
                <a href="{{ $adminLoginUrl }}" class="inline-flex items-center min-h-[42px] px-4 rounded-full text-sm font-semibold text-gray-200 bg-white/5 hover:text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">Administração</a>
            </nav>
        </div>
    </footer>
</x-guest-layout>
