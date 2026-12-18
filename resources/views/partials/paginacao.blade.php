{{-- Navegação entre páginas. Some com uma página só. O href funciona sem JS e em nova aba; o clique
     troca a página pelo Livewire, e a lista rola e recebe o foco (evento 'pagina-trocada'). --}}
@if ($paginador->lastPage() > 1)
  @php
    $botao = 'inline-flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm font-semibold';
    $link = "$botao border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary";
    $inativo = "$botao cursor-not-allowed border-slate-100 bg-slate-50 text-slate-400";
    $atual = $paginador->currentPage();
  @endphp
  <nav aria-label="Paginação" class="flex flex-col items-center gap-3 pt-4 sm:flex-row sm:justify-between">
    <p class="text-sm text-slate-600">
      Mostrando <span class="font-semibold text-slate-900">{{ $paginador->firstItem() }}–{{ $paginador->lastItem() }}</span>
      de <span class="font-semibold text-slate-900">{{ $paginador->total() }}</span>
    </p>
    <ul class="flex items-center gap-1">
      <li>
        @if ($paginador->onFirstPage())
          <span class="{{ $inativo }}" aria-disabled="true">Anterior</span>
        @else
          <a href="{{ $paginador->url($atual - 1) }}" rel="prev" class="{{ $link }}" wire:click.prevent="irParaPagina({{ $atual - 1 }})">Anterior</a>
        @endif
      </li>
      <li class="px-2 text-sm text-slate-600 sm:hidden">{{ $atual }} de {{ $paginador->lastPage() }}</li>
      @foreach (\App\Support\Paginas::visiveis($atual, $paginador->lastPage()) as $pagina)
        <li class="hidden sm:block">
          @if ($pagina === \App\Support\Paginas::SALTO)
            <span class="px-1 text-sm text-slate-600" aria-hidden="true">…</span>
          @elseif ($pagina === $atual)
            <span class="{{ $botao }} border-primary bg-primary text-white" aria-current="page"><span class="sr-only">Página </span>{{ $pagina }}</span>
          @else
            <a href="{{ $paginador->url($pagina) }}" class="{{ $link }}" wire:click.prevent="irParaPagina({{ $pagina }})"><span class="sr-only">Página </span>{{ $pagina }}</a>
          @endif
        </li>
      @endforeach
      <li>
        @if ($paginador->hasMorePages())
          <a href="{{ $paginador->url($atual + 1) }}" rel="next" class="{{ $link }}" wire:click.prevent="irParaPagina({{ $atual + 1 }})">Próxima</a>
        @else
          <span class="{{ $inativo }}" aria-disabled="true">Próxima</span>
        @endif
      </li>
    </ul>
  </nav>
@endif
