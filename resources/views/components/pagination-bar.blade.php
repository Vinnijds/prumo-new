@props(['paginator', 'singular' => 'item', 'plural' => 'itens'])
<div class="px-6 py-4 border-t border-gray-100 flex flex-wrap gap-3 items-center justify-between">
    <span class="text-sm text-gray-500">
        Exibindo {{ $paginator->count() }} de {{ $paginator->total() }} {{ $paginator->total() === 1 ? $singular : $plural }}.
    </span>
    @if ($paginator->hasPages())
        <nav class="flex flex-wrap items-center gap-1" aria-label="Paginação">
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1.5 text-sm font-semibold text-gray-400">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 rounded-full text-sm font-bold text-brand hover:bg-brand/10 transition">Anterior</a>
            @endif

            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span aria-current="page" class="px-2.5 text-sm font-bold bg-brand text-white rounded-full inline-flex items-center justify-center min-w-[30px] h-[30px] shadow-sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="px-2.5 text-sm font-bold text-gray-600 hover:text-brand hover:bg-brand/10 rounded-full inline-flex items-center justify-center min-w-[30px] h-[30px] transition">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 rounded-full text-sm font-bold text-brand hover:bg-brand/10 transition">Próxima</a>
            @else
                <span class="px-3 py-1.5 text-sm font-semibold text-gray-400">Próxima</span>
            @endif
        </nav>
    @endif
</div>
