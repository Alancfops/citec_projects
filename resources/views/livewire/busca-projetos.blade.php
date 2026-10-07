@php $colunas = 'md:grid-cols-[minmax(0,2fr)_5.5rem_minmax(0,1fr)_minmax(0,1fr)_9rem] md:gap-4'; @endphp
<div>
  <header class="bg-primary">
    <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-4 md:px-8">
      @include('partials.marca')
      <div class="flex items-center gap-2">
        @include('partials.alternar-tema')
        <a href="{{ route('raiz') }}" class="inline-flex h-10 items-center rounded-md border border-white/25 px-3 text-sm font-semibold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-accent">Voltar ao quadro</a>
      </div>
    </div>
  </header>

  {{-- Uma coluna central (não a largura toda), para a página não parecer vazia: título, busca e
       filtros juntos no topo, resultados logo abaixo. --}}
  <main class="mx-auto w-full max-w-5xl px-4 pb-10 sm:px-8">
    <h1 class="pt-8 text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Buscar em todos os semestres</h1>
    <p class="mt-1 text-sm text-zinc-600">Procura no nome do projeto, no professor/cliente e nos devs, de qualquer semestre.</p>
    <form method="get" action="{{ route('projetos.index') }}" role="search" wire:submit="$refresh"
          class="flex flex-col gap-3 pt-5 pb-5">
      <div class="flex w-full gap-2">
        <div class="flex h-11 min-w-0 flex-1 overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm transition-shadow focus-within:border-primary-300 focus-within:ring-3 focus-within:ring-primary-100">
          <div class="relative min-w-0 flex-1">
            <label for="q" class="sr-only">Buscar em todos os semestres</label>
            <img src="{{ asset('icones/busca.svg') }}" alt="" width="16" height="16" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
            <input type="search" id="q" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Projeto, professor ou dev"
                   autocomplete="off" @if (blank(trim($q))) autofocus @endif
                   class="h-full w-full border-0 bg-transparent pr-2 pl-9 text-sm text-zinc-900 placeholder:text-zinc-500 focus:outline-none">
          </div>
          @include('partials.escopo-busca')
        </div>
        <button type="submit" class="botao-primario cursor-pointer rounded-lg px-5">Buscar</button>
      </div>

      <fieldset class="flex flex-wrap gap-2">
        <legend class="sr-only">Filtrar por status</legend>
        @foreach (['' => 'Todos'] + \App\Models\Projeto::ROTULOS_STATUS as $valor => $rotulo)
          <label class="shrink-0">
            <input type="radio" name="status" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
            <span class="inline-flex cursor-pointer items-center rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-[13px] font-semibold text-zinc-600 peer-not-checked:hover:border-primary-300 peer-not-checked:hover:bg-primary-50 peer-not-checked:hover:text-primary-700 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
              {{ $rotulo }}
            </span>
          </label>
        @endforeach
      </fieldset>
    </form>

    <div id="resultados-busca" tabindex="-1" class="block scroll-mt-4 focus:outline-none"
         x-data x-on:pagina-trocada.window="$nextTick(() => { $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); $el.focus({ preventScroll: true }) })">
      @if ($projetos === null)
        <div id="busca-vazia" class="flex flex-col items-center px-6 py-10 text-center">
          <span class="flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
          </span>
          <p class="mt-3 font-semibold text-zinc-900">Digite um termo para buscar em todos os semestres</p>
          <p class="mt-1 text-sm text-zinc-600">Os resultados aparecem aqui enquanto você digita.</p>
        </div>
      @elseif ($projetos->isEmpty())
        <div id="sem-resultados" class="rounded-lg border border-zinc-200 bg-white px-6 py-12 text-center">
          <p class="text-zinc-600">Nenhum projeto encontrado para <strong class="text-zinc-900">“{{ trim($q) }}”</strong>{{ $status !== '' ? ' com esse status' : '' }}.</p>
          @if ($status !== '')
            <a href="{{ route('projetos.index', ['q' => $q]) }}" wire:click.prevent="$set('status', '')"
               class="mt-2 inline-block text-sm font-semibold text-primary underline">Buscar em todos os status</a>
          @endif
        </div>
      @else
        <p class="pb-3 text-sm text-zinc-600">
          <span class="font-semibold text-zinc-900">{{ $projetos->total() }}</span>
          {{ $projetos->total() === 1 ? 'projeto encontrado' : 'projetos encontrados' }}
          para <strong class="text-zinc-900">“{{ trim($q) }}”</strong>
        </p>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
          <div class="hidden border-b border-zinc-200 bg-gray-50 px-5 py-3 text-[13px] font-semibold text-zinc-600 md:grid {{ $colunas }}" aria-hidden="true">
            <span>Nome do Projeto</span>
            <span>Semestre</span>
            <span>Professor / Cliente</span>
            <span>Dev(s)</span>
            <span>Status</span>
          </div>

          <ul id="resultados">
            @foreach ($projetos as $projeto)
              <li class="border-b border-zinc-200 last:border-b-0" wire:key="resultado-{{ $projeto->id }}">
                {{-- Abre o projeto na janela do quadro do semestre dele, sem levar a busca geral junto. --}}
                <a href="{{ route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]) }}"
                   class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 px-4 py-3.5 text-sm hover:bg-primary-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary md:items-center md:px-5 {{ $colunas }}">
                  <span class="col-start-1 min-w-0">
                    <span class="line-clamp-2 font-medium text-zinc-900 md:block md:truncate">{{ $projeto->nome }}</span>
                    @include('projetos.selo-origem', ['projeto' => $projeto])
                  </span>
                  <span class="col-start-1 row-start-2 md:col-start-2 md:row-start-1">
                    <span class="sr-only">Semestre </span>
                    <span class="semestre inline-flex rounded-md border border-primary-100 bg-primary-50 px-2 py-0.5 text-xs font-bold text-primary tabular-nums">{{ $projeto->quadro->semestre }}</span>
                  </span>
                  <span class="col-start-1 row-start-3 text-zinc-600 md:col-start-3 md:row-start-1 md:truncate">
                    <span class="md:hidden">Prof.: </span>@include('partials.valor', ['valor' => $projeto->professor_cliente])
                  </span>
                  <span class="col-start-1 row-start-4 text-zinc-600 md:col-start-4 md:row-start-1 md:truncate">
                    <span class="md:hidden">Dev: </span>@include('partials.valor', ['valor' => $projeto->devs_texto])
                  </span>
                  <span class="col-start-2 row-span-4 row-start-1 self-start md:col-start-5 md:row-span-1 md:self-center">
                    @include('projetos.pilula-status', ['projeto' => $projeto])
                  </span>
                </a>
              </li>
            @endforeach
          </ul>
        </div>

        @include('partials.paginacao', ['paginador' => $projetos])
      @endif
    </div>
  </main>
</div>
