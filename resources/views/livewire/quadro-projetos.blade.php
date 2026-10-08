@php
  $filtros = $this->filtros();
  $filtrosExportacao = collect($filtros)->only(['q', 'status', 'finalidade', 'sort', 'dir'])->all();
  $rotulosFinalidade = [...\App\Models\Projeto::ROTULOS_FINALIDADE, \App\Models\Projeto::FILTRO_SEM_FINALIDADE => 'Não informada'];
  $resumoFinalidade = match (count($finalidades)) { 0 => 'todas', 1 => $rotulosFinalidade[$finalidades[0]], default => count($finalidades).' selecionadas' };
  $colunaOrdenada = $this->colunaOrdenada();
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $vigente = $quadros->first();
  $total = array_sum($contagens);
  $menu = 'flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-slate-700 hover:bg-primary-50 hover:text-primary-700 focus-visible:bg-primary-50 focus-visible:outline-none';
@endphp
{{-- Etapas no computador: a página tem a altura da tela e o quadro ocupa o que sobra (as colunas rolam
     por dentro), sem rolagem da página. --}}
<div class="flex min-h-dvh {{ $visao === 'etapas' ? 'md:h-dvh' : '' }}" x-data="{ menu: false, novoSemestre: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false">
  @include('partials.menu-lateral')

  <div class="flex min-w-0 flex-1 flex-col md:min-h-0">
  <header class="border-b border-slate-200 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-4 md:h-[5.5rem] md:px-8 md:py-0">
      <div class="flex items-center gap-2">
        {{-- No celular o menu lateral não aparece: este botão o abre. --}}
        <button type="button" x-on:click="menu = true" aria-controls="menu-lateral" aria-label="Abrir menu de semestres" class="botao-icone -ml-2 md:hidden">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
        </button>
        @include('partials.marca')
      </div>

      <div class="grid w-full grid-cols-[1fr_1fr_auto] items-center gap-2 sm:flex sm:w-auto">
        {{-- Importar / Exportar: menus nativos (<details>), funcionam sem JS. --}}
        <details class="group relative" x-data x-on:click.outside="$el.removeAttribute('open')">
          <summary class="botao-secundario h-9 w-full cursor-pointer list-none px-3 py-0 [&::-webkit-details-marker]:hidden">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
            Exportar
          </summary>
          <div class="absolute left-0 z-30 mt-2 w-60 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-[0_8px_24px_rgba(15,23,43,0.12)] sm:right-0 sm:left-auto">
            <p class="px-3 pt-1.5 pb-1 text-xs text-slate-500">Projetos de {{ $quadro }}{{ $q !== '' || $status !== '' || $finalidade !== '' ? ', com os filtros atuais' : '' }}</p>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'xlsx', ...$filtrosExportacao]) }}" class="{{ $menu }}">Planilha do Excel (.xlsx)</a>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', ...$filtrosExportacao]) }}" class="{{ $menu }}">CSV (.csv)</a>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'pdf', ...$filtrosExportacao]) }}" class="{{ $menu }}">PDF para imprimir (.pdf)</a>
          </div>
        </details>

        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'importar']) }}" wire:click.prevent="importar" class="botao-secundario h-9 px-3 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10V2m0 0L5 5m3-3 3 3M3 12v1.5h10V12"/></svg>
          Importar
        </a>

        <span class="mx-1.5 hidden h-6 w-px bg-slate-200 sm:block" aria-hidden="true"></span>
        @include('partials.alternar-tema')

        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo']) }}" wire:click.prevent="novo"
           class="botao-acao order-first col-span-3 h-9 py-0 sm:order-none">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo projeto
        </a>
      </div>
    </div>
  </header>

  @include('partials.flash')
  @if ($aviso !== '')
    <div role="status" class="px-4 pt-4 sm:px-8">
      <p class="rounded-md bg-primary-100 px-4 py-2 text-sm text-primary-700">{{ $aviso }}</p>
    </div>
  @endif

  <main class="mx-auto flex w-full max-w-[1900px] flex-1 flex-col pt-6 md:min-h-0 md:pt-7">
    <div class="flex flex-col px-4 md:px-8">
      @unless ($quadro->is($vigente))
        <p class="mb-4 rounded-md border border-accent-300 bg-accent-50 px-4 py-2 text-sm text-accent-900">
          Você está vendo o semestre <strong>{{ $quadro }}</strong>, que já passou.
          <a href="{{ route('raiz') }}" class="font-semibold underline">Ir para o vigente</a>
        </p>
      @endunless

      {{-- Etapas: os indicadores do quadro (quantos aparecem e a legenda das cores das etapas) acima do título. --}}
      @if ($visao === 'etapas')
        <div id="indicadores-kanban" class="mb-4 flex flex-wrap justify-between gap-x-6 gap-y-2 text-xs text-slate-600">
          @php $noQuadro = collect($colunas)->sum(fn ($coluna) => $coluna['projetos']->count()); @endphp
          <span id="total-kanban">{{ $noQuadro }} de {{ $total }} {{ $total === 1 ? 'projeto' : 'projetos' }} neste quadro</span>
          <span class="flex gap-4" aria-hidden="true">
            <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-primary"></i>Etapa atual</span>
            <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-accent"></i>Em revisão</span>
            <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-emerald-700"></i>Etapa concluída</span>
          </span>
        </div>
      @endif

      <div class="flex flex-wrap items-center justify-between gap-x-5 gap-y-2">
        <div>
          <h1 class="text-[1.75rem] leading-tight font-extrabold tracking-tight text-slate-900">Semestre {{ $quadro }}</h1>
          <p id="resumo-semestre" class="mt-2 flex items-center gap-2 text-[13px] text-slate-600">
            <span>{{ $total }} {{ $total === 1 ? 'projeto' : 'projetos' }}</span><span aria-hidden="true">·</span>
            <span class="size-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
            <span>{{ $contagens['concluido'] }} {{ $contagens['concluido'] === 1 ? 'concluído' : 'concluídos' }}</span>
          </p>
        </div>
        <p id="periodo-semestre" class="hidden items-center gap-2 text-xs text-slate-600 sm:flex">
          <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="2" y="3" width="12" height="11" rx="1.5"/><path d="M2 6.5h12M5.5 1.5v3M10.5 1.5v3"/></svg>
          {{ $quadro->periodo() }}
        </p>
      </div>

      {{-- Busca do semestre: aplicada na hora pelo Livewire (sem JS, o formulário GET faz o mesmo). O
           atalho "Todos os semestres" abre o painel de busca geral, levando o termo junto. --}}
      <div class="mt-7 flex flex-col gap-3 border-b border-slate-200 pb-5 md:flex-row md:items-center md:justify-between">
        <form method="get" action="{{ route('quadros.show', $quadro) }}" role="search" class="w-full md:w-[min(36rem,55vw)]">
          <div class="flex h-11 w-full items-center overflow-hidden rounded-md border border-slate-200 bg-white pr-1 transition-shadow focus-within:border-primary-300 focus-within:ring-3 focus-within:ring-primary-100">
            <div class="relative h-full min-w-0 flex-1">
              <label for="q" class="sr-only">Buscar neste semestre</label>
              <img src="{{ asset('icones/busca.svg') }}" alt="" width="15" height="15" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
              <input type="search" id="q" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Buscar neste semestre…" autocomplete="off"
                     class="h-full w-full border-0 bg-transparent pr-2 pl-9 text-[13px] text-slate-900 placeholder:text-slate-500 focus:outline-none">
            </div>
            <a id="buscar-todos" href="{{ route('quadros.show', ['quadro' => $quadro, 'painel' => 'busca', 'busca' => $q !== '' ? $q : null]) }}" wire:click.prevent="buscar"
               class="inline-flex h-8 shrink-0 items-center gap-1.5 border-l border-slate-200 px-3 text-[13px] font-semibold whitespace-nowrap text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">
              <span class="max-sm:sr-only">Todos os semestres</span>
              <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 8h11m0 0-4-4m4 4-4 4"/></svg>
            </a>
          </div>
          @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
          @if ($sort !== '')<input type="hidden" name="sort" value="{{ $sort }}">@endif
          @if ($dir !== '')<input type="hidden" name="dir" value="{{ $dir }}">@endif
        </form>

        <div role="radiogroup" aria-label="Modo de visualização" class="inline-flex self-end rounded-md border border-slate-200 bg-white p-0.5 md:self-auto">
          @foreach (['tabela' => 'Tabela', 'etapas' => 'Etapas'] as $chave => $rotulo)
            @php $ativa = $visao === $chave; @endphp
            <a href="{{ route('quadros.show', ['quadro' => $quadro, ...collect($filtros)->except(['visao', 'page'])->all(), ...($chave === 'etapas' ? ['visao' => 'etapas'] : [])]) }}"
               role="radio" aria-checked="{{ $ativa ? 'true' : 'false' }}" wire:click.prevent="mudarVisao('{{ $chave }}')"
               class="inline-flex h-8 items-center gap-1.5 rounded px-3 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-primary {{ $ativa ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100' }}">
              @if ($chave === 'etapas')
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="3.5" height="11" rx="1"/><rect x="6.25" y="2.5" width="3.5" height="11" rx="1"/><rect x="11" y="2.5" width="3.5" height="11" rx="1"/></svg>
              @else
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="13" height="11" rx="1.5"/><path d="M1.5 6.5h13M1.5 10h13M6 6.5v7"/></svg>
              @endif
              {{ $rotulo }}
            </a>
          @endforeach
        </div>
      </div>

      {{-- Computador: status e finalidade numa linha. Celular: um botão "Filtros" abre uma telinha com
           os dois, para a barra não ficar cheia. --}}
      @php $filtrosAtivos = ($status !== '' ? 1 : 0) + count($finalidades); @endphp
      <div class="mt-5 mb-6 flex items-center gap-2" x-data="{ filtrosAbertos: false }" x-on:keydown.escape.window="filtrosAbertos = false">
        <div id="filtros-linha" class="hidden md:flex md:flex-wrap md:items-center md:gap-2">
          <fieldset class="flex flex-wrap gap-2">
            <legend class="sr-only">Filtrar por status</legend>
            @foreach (['' => ['Todos', 'todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $s, $contagens[$s]]])->all() as $valor => [$rotulo, $chave, $contagem])
              <label class="group shrink-0">
                <input type="radio" name="status" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
                <span class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[13px] font-semibold text-slate-700 peer-not-checked:hover:border-primary-300 peer-checked:border-transparent peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                  {{ $rotulo }}
                  <span id="contador_{{ $chave }}" class="rounded bg-slate-100 px-1.5 text-[11px] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $contagem }}</span>
                </span>
              </label>
            @endforeach
          </fieldset>

          {{-- Finalidade: várias de uma vez, num menu para não alongar a barra de filtros. --}}
          <details id="filtro-finalidade" class="group relative shrink-0" x-data x-on:click.outside="$el.removeAttribute('open')">
            <summary class="inline-flex h-8 cursor-pointer list-none items-center gap-1.5 rounded-md border px-3 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden {{ $finalidades ? 'border-transparent bg-primary-100 text-primary-700' : 'border-slate-200 bg-white text-slate-700 hover:border-primary-300' }}">
              Finalidade: {{ $resumoFinalidade }}
              <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="12" height="12">
            </summary>
            <fieldset class="absolute left-0 z-30 mt-2 w-60 rounded-lg border border-slate-200 bg-white p-2 shadow-[0_8px_24px_rgba(15,23,43,0.12)]">
              <legend class="sr-only">Filtrar por finalidade</legend>
              @foreach ($rotulosFinalidade as $chave => $rotulo)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 text-sm text-slate-700 hover:bg-primary-50">
                  <input type="checkbox" name="finalidade[]" value="{{ $chave }}" wire:model.live="finalidades" @checked(in_array($chave, $finalidades, true))
                         class="size-4 rounded border-slate-300 accent-primary">
                  {{ $rotulo }}
                </label>
              @endforeach
              @if ($finalidades)
                <button type="button" wire:click="limparFinalidades" class="mt-1 w-full cursor-pointer rounded-md px-2 py-1.5 text-left text-xs font-semibold text-primary hover:bg-primary-50">Mostrar todas</button>
              @endif
            </fieldset>
          </details>
        </div>

        <button type="button" id="abrir-filtros" x-on:click="filtrosAbertos = true" aria-haspopup="dialog"
                class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border px-3 text-sm font-semibold md:hidden {{ $filtrosAtivos ? 'border-transparent bg-primary-100 text-primary-700' : 'border-slate-200 bg-white text-slate-700' }}">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2 4h12M4.5 8h7M7 12h2"/></svg>
          Filtros
          @if ($filtrosAtivos)
            <span class="quantidade rounded-full bg-primary px-1.5 text-xs font-bold text-white">{{ $filtrosAtivos }}</span>
          @endif
        </button>

        {{-- Telinha de filtros (celular): sobe de baixo, aplica na hora e "Ver projetos" fecha. --}}
        <div x-show="filtrosAbertos" x-cloak x-bind:data-trava-rolagem="filtrosAbertos" class="fixed inset-0 z-40 md:hidden">
          <div class="absolute inset-0 bg-slate-950/40" x-on:click="filtrosAbertos = false" aria-hidden="true"></div>
          <div id="filtros-movel" role="dialog" aria-modal="true" aria-labelledby="filtros-movel-titulo"
               class="absolute inset-x-0 bottom-0 flex max-h-[85dvh] flex-col rounded-t-2xl bg-white shadow-[0_-8px_24px_rgba(17,32,65,0.18)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
              <h2 id="filtros-movel-titulo" class="text-lg font-bold text-slate-900">Filtros</h2>
              <button type="button" x-on:click="filtrosAbertos = false" aria-label="Fechar filtros" class="cursor-pointer rounded-lg p-2 text-slate-600 hover:bg-slate-100">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
              </button>
            </div>

            <div class="flex-1 space-y-6 overflow-y-auto px-5 py-4">
              <fieldset>
                <legend class="mb-2 text-sm font-semibold text-slate-900">Status</legend>
                <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                  @foreach (['' => ['Todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $contagens[$s]]])->all() as $valor => [$rotulo, $contagem])
                    <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm text-slate-800 has-checked:bg-primary-50">
                      <input type="radio" name="status_movel" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="size-4 accent-primary">
                      <span class="flex-1">{{ $rotulo }}</span>
                      <span class="text-xs font-semibold text-slate-500 tabular-nums">{{ $contagem }}</span>
                    </label>
                  @endforeach
                </div>
              </fieldset>

              <fieldset>
                <legend class="mb-2 text-sm font-semibold text-slate-900">Finalidade</legend>
                <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                  @foreach ($rotulosFinalidade as $chave => $rotulo)
                    <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm text-slate-800 has-checked:bg-primary-50">
                      <input type="checkbox" name="finalidade_movel[]" value="{{ $chave }}" wire:model.live="finalidades" @checked(in_array($chave, $finalidades, true)) class="size-4 accent-primary">
                      {{ $rotulo }}
                    </label>
                  @endforeach
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Nenhuma marcada mostra todas.</p>
              </fieldset>
            </div>

            <div class="flex gap-2 border-t border-slate-100 px-5 py-4">
              <button type="button" wire:click="limparFiltros" class="botao-secundario cursor-pointer" @disabled(! $filtrosAtivos)>Limpar</button>
              <button type="button" x-on:click="filtrosAbertos = false" class="botao-acao flex-1 cursor-pointer">Ver projetos</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    @if ($visao === 'etapas')
      @include('quadro.kanban')
    @else
      @include('quadro.tabela')
    @endif

    @include('quadro.painel')
    @include('quadro.busca')
  </main>
  </div>
</div>
