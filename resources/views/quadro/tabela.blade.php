{{-- Visão "Tabela": lista paginada (50 por página), ordenável pelo cabeçalho. --}}
<div id="tabela" tabindex="-1" class="block scroll-mt-4 px-4 pb-10 focus:outline-none md:px-8"
     x-data x-on:pagina-trocada.window="$nextTick(() => { $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); $el.focus({ preventScroll: true }) })">
  <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <div class="hidden border-b border-slate-200 bg-slate-100 px-5 py-3 text-[0.6875rem] font-bold tracking-wide text-slate-600 uppercase md:grid md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.2fr)_9rem] md:gap-4 lg:grid-cols-[minmax(0,1fr)_13.75rem_16.25rem_10rem] lg:gap-0">
      @foreach (['nome' => 'Nome do projeto', 'professor' => 'Professor / Cliente', 'devs' => 'Dev(s)', 'status' => 'Status'] as $coluna => $rotulo)
        @php
          $ativa = $colunaOrdenada === $coluna;
          $descendente = $ativa && $dir === 'desc';
          $proximaDirecao = $ativa && ! $descendente ? 'desc' : 'asc';
          $href = route('quadros.show', ['quadro' => $quadro, ...collect($filtros)->except('page')->all(), 'sort' => $coluna, 'dir' => $proximaDirecao]);
        @endphp
        <span>
          <a href="{{ $href }}" wire:click.prevent="ordenar('{{ $coluna }}')" class="inline-flex items-center gap-1.5 hover:text-primary-700"
             @if ($ativa) aria-sort="{{ $descendente ? 'descending' : 'ascending' }}" @endif>
            {{ $rotulo }}
            @if ($ativa)
              <span class="text-primary" aria-hidden="true">{{ $descendente ? '↓' : '↑' }}</span>
            @else
              <img src="{{ asset('icones/ordenar.svg') }}" alt="" width="14" height="14">
            @endif
          </a>
        </span>
      @endforeach
    </div>

    <div id="projetos-linhas">
      @foreach ($projetos as $projeto)
        @include('projetos.linha', ['projeto' => $projeto, 'quadro' => $quadro, 'filtros' => $filtros])
      @endforeach
    </div>

    @if ($projetos->isEmpty())
      <div id="vazio" class="px-6 py-12 text-center">
        @if ($q !== '' || $status !== '' || $finalidade !== '')
          <p class="text-slate-600">Nenhum projeto encontrado com esses filtros.</p>
          <a href="{{ route('quadros.show', $quadro) }}" class="mt-2 inline-block text-sm font-semibold text-primary underline">Limpar filtros</a>
        @else
          <p class="text-slate-600">Nenhum projeto neste semestre ainda.</p>
          <p class="mt-1 text-sm text-slate-500">Cadastre um a um ou importe uma planilha.</p>
        @endif
      </div>
    @endif
  </div>

  @include('partials.paginacao', ['paginador' => $projetos])
</div>
