@php
  $filtros = $this->filtros();
  $filtrosExportacao = collect($filtros)->only(['q', 'status', 'finalidade', 'sort', 'dir'])->all();
  $rotulosFinalidade = [...\App\Models\Projeto::ROTULOS_FINALIDADE, \App\Models\Projeto::FILTRO_SEM_FINALIDADE => 'Não informada'];
  $resumoFinalidade = match (count($finalidades)) { 0 => 'todas', 1 => $rotulosFinalidade[$finalidades[0]], default => count($finalidades).' selecionadas' };
  $colunaOrdenada = $this->colunaOrdenada();
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $semestreVigente = \App\Models\Quadro::semestrePara(today());
  $total = array_sum($contagens);
  $filtrosAtivos = ($status !== '' ? 1 : 0) + count($finalidades);
@endphp
{{-- Etapas no computador: a página tem a altura da tela e o quadro ocupa o que sobra (as colunas rolam
     por dentro), sem rolagem da página. --}}
<div class="flex min-h-dvh {{ $visao === 'etapas' ? 'md:h-dvh' : '' }}" x-data="{ menu: false, novoSemestre: false, exportar: false, filtros: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false; filtros = false">
  @include('partials.menu-lateral')
  @can('exportar')
  @include('partials.janela-exportar', [
    'rota' => 'quadros.exportar', 'parametros' => ['quadro' => $quadro, ...$filtrosExportacao],
    'exportaveis' => $exportaveis, 'total' => $total, 'descricao' => \App\Planilhas\ColunasProjeto::descreverFiltros($filtrosExportacao),
  ])
  @endcan

  <div class="flex min-w-0 flex-1 flex-col md:min-h-0">
  <header class="border-b border-slate-200 bg-white">
    <div class="flex items-center justify-between gap-3 px-4 py-3 md:h-[5.5rem] md:px-8 md:py-0">
      <div class="flex min-w-0 items-center gap-2">
        {{-- No celular o menu lateral não aparece: este botão o abre. --}}
        <button type="button" x-on:click="menu = true" aria-controls="menu-lateral" aria-label="Abrir menu de semestres" class="botao-icone -ml-2 md:hidden">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
        </button>
        @include('partials.marca')
      </div>

      {{-- Computador: as ações à vista. Celular: no menu ⋯ (e "Novo projeto" ao lado do título). --}}
      <div class="hidden items-center gap-2 md:flex">
        @can('apresentar')
          {{-- Modo apresentação (TV): só o perfil CITEC; só no computador (a TV fica ligada num). --}}
          <a href="{{ route('quadros.apresentacao', $quadro) }}" id="abrir-apresentacao" class="botao-secundario h-9 px-3 py-0">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1.5" y="2.5" width="13" height="9" rx="1.2"/><path d="M5.5 14h5M8 11.5V14"/></svg>
            Modo apresentação
          </a>
        @endcan
        @can('exportar')
        <button type="button" aria-haspopup="dialog" aria-controls="janela-exportar" x-on:click="exportar = true" class="botao-secundario h-9 cursor-pointer px-3 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10V2m0 0L5 5m3-3 3 3M3 12v1.5h10V12"/></svg>
          Exportar
        </button>
        @endcan

        @can('importar')
        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'importar']) }}" wire:click.prevent="importar" class="botao-secundario h-9 px-3 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
          Importar
        </a>
        @endcan

        <span class="mx-1.5 h-6 w-px bg-slate-200" aria-hidden="true"></span>
        @include('partials.alternar-tema')

        @can('editar_projetos')
        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo']) }}" wire:click.prevent="novo" class="botao-acao h-9 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo projeto
        </a>
        @endcan
      </div>
      @include('partials.menu-acoes', ['exportar' => Gate::allows('exportar'), 'importar' => Gate::allows('importar') ? route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'importar']) : null])
    </div>
  </header>

  @include('partials.flash')
  @if ($aviso !== '')
    <div role="status" class="px-4 pt-4 sm:px-8">
      <p class="rounded-md bg-primary-100 px-4 py-2 text-sm text-primary-700">{{ $aviso }}</p>
    </div>
  @endif

  <main class="mx-auto flex w-full max-w-[118.75rem] flex-1 flex-col pt-6 md:min-h-0 md:pt-7">
    <div class="flex flex-col px-4 md:px-8">
      @include('partials.aviso-semestre', ['rotaVigente' => 'raiz'])

      <div class="flex items-start justify-between gap-x-5 gap-y-2 md:flex-wrap md:items-center">
        <div class="min-w-0">
          <h1 class="text-[1.3rem] leading-tight font-extrabold tracking-tight whitespace-nowrap text-slate-900 sm:text-[1.5rem] md:text-[1.75rem]">Semestre {{ $quadro }}</h1>
          <p id="resumo-semestre" class="mt-2 flex items-center gap-2 text-[0.8125rem] whitespace-nowrap text-slate-600">
            <span>{{ $total }} {{ $total === 1 ? 'projeto' : 'projetos' }}</span><span aria-hidden="true">·</span>
            <span class="size-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
            <span>{{ $contagens['concluido'] }} {{ $contagens['concluido'] === 1 ? 'concluído' : 'concluídos' }}</span>
          </p>
          {{-- Sempre à vista, contornado de vermelho (preenche ao passar o mouse ou clicar). Só o semestre
               vazio que não é o vigente (criado por engano) sai, com confirmação; nos outros o clique abre
               uma janela só de aviso com o motivo. --}}
          @can('semestres')
          <button type="button" id="excluir-semestre" wire:click="excluirSemestre"
                  @if ($motivoExclusao)
                    data-confirmar-titulo="Não é possível excluir" data-confirmar-aviso data-confirmar="{{ $motivoExclusao }}"
                  @else
                    data-confirmar-titulo="Excluir semestre {{ $quadro }}?" data-confirmar-botao="Excluir semestre" data-confirmar-perigo
                    data-confirmar="O semestre {{ $quadro }} não tem projetos e sai do menu de semestres. Dá para criá-lo de novo depois, se for o próximo da sequência."
                  @endif
                  class="botao-perigo mt-3 h-8">
              <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 4.5h11M6.5 4.5V3h3v1.5M4 4.5l.6 8.6a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9l.6-8.6M6.75 7v4.5M9.25 7v4.5"/></svg>
              Excluir semestre
            </button>
          @endcan
        </div>
        @can('editar_projetos')
        <a id="novo-projeto-movel" href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo']) }}" wire:click.prevent="novo"
           class="botao-acao h-9 shrink-0 px-3 py-0 md:hidden">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo <span class="max-sm:sr-only">projeto</span>
        </a>
        @endcan
        <p id="periodo-semestre" class="hidden items-center gap-2 text-xs text-slate-600 md:flex">
          <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="2" y="3" width="12" height="11" rx="1.5"/><path d="M2 6.5h12M5.5 1.5v3M10.5 1.5v3"/></svg>
          {{ $quadro->periodo() }}
        </p>
      </div>

      {{-- Busca do semestre: aplicada na hora pelo Livewire (sem JS, o formulário GET faz o mesmo). O
           atalho "Todos os semestres" abre o painel de busca geral, levando o termo junto. --}}
      <div class="mt-7 flex flex-col gap-3 border-b border-slate-200 pb-5 md:flex-row md:items-center md:justify-between">
        <form method="get" action="{{ route('quadros.show', $quadro) }}" role="search" class="w-full md:w-[min(42rem,60vw)]">
          <div class="flex h-12 w-full items-center overflow-hidden rounded-md border border-slate-200 bg-white pr-1 transition-shadow focus-within:border-primary-300 focus-within:ring-3 focus-within:ring-primary-100">
            <div class="relative h-full min-w-0 flex-1">
              <label for="q" class="sr-only">Buscar neste semestre</label>
              <img src="{{ asset('icones/busca.svg') }}" alt="" width="15" height="15" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
              <input type="search" id="q" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Buscar neste semestre…" autocomplete="off"
                     class="h-full w-full border-0 bg-transparent pr-2 pl-9 text-[0.8125rem] text-slate-900 placeholder:text-slate-500 focus:outline-none">
            </div>
            <a id="buscar-todos" href="{{ route('quadros.show', ['quadro' => $quadro, 'painel' => 'busca', 'busca' => $q !== '' ? $q : null]) }}" wire:click.prevent="buscar"
               class="inline-flex h-8 shrink-0 items-center gap-1.5 border-l border-slate-200 px-3 text-[0.8125rem] font-semibold whitespace-nowrap text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">
              <span class="max-sm:sr-only">Todos os semestres</span>
              <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 8h11m0 0-4-4m4 4-4 4"/></svg>
            </a>
          </div>
          @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
          @if ($sort !== '')<input type="hidden" name="sort" value="{{ $sort }}">@endif
          @if ($dir !== '')<input type="hidden" name="dir" value="{{ $dir }}">@endif
        </form>

        {{-- Celular: o botão "Filtros" (abre a janela de status e finalidade) e a troca de visão só com ícones, numa linha. --}}
        <div class="flex items-center justify-between gap-2">
        <button type="button" id="abrir-filtros" x-on:click="filtros = true" aria-haspopup="dialog" aria-controls="filtros-movel"
                class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border px-3 text-[0.8125rem] font-semibold md:hidden {{ $filtrosAtivos ? 'border-transparent bg-primary-100 text-primary-700' : 'border-slate-200 bg-white text-slate-700' }}">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2 4h12M4.5 8h7M7 12h2"/></svg>
          Filtros
          @if ($filtrosAtivos)
            <span class="quantidade rounded bg-primary px-1.5 text-[0.6875rem] font-bold text-white tabular-nums">{{ $filtrosAtivos }}</span>
          @endif
        </button>

        <div role="radiogroup" aria-label="Modo de visualização" class="inline-flex rounded-md border border-slate-200 bg-white p-0.5">
          @foreach (['tabela' => 'Tabela', 'etapas' => 'Etapas'] as $chave => $rotulo)
            @php $ativa = $visao === $chave; @endphp
            <a href="{{ route('quadros.show', ['quadro' => $quadro, ...collect($filtros)->except(['visao', 'page', 'coluna'])->all(), ...($chave === 'etapas' ? ['visao' => 'etapas'] : [])]) }}"
               role="radio" aria-checked="{{ $ativa ? 'true' : 'false' }}" wire:click.prevent="mudarVisao('{{ $chave }}')"
               class="inline-flex h-8 items-center gap-1.5 rounded px-2.5 text-[0.8125rem] font-semibold focus-visible:outline-2 md:px-3 focus-visible:outline-primary {{ $ativa ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100' }}">
              @if ($chave === 'etapas')
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="3.5" height="11" rx="1"/><rect x="6.25" y="2.5" width="3.5" height="11" rx="1"/><rect x="11" y="2.5" width="3.5" height="11" rx="1"/></svg>
              @else
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="13" height="11" rx="1.5"/><path d="M1.5 6.5h13M1.5 10h13M6 6.5v7"/></svg>
              @endif
              <span class="max-md:sr-only">{{ $rotulo }}</span>
            </a>
          @endforeach
        </div>
        </div>
      </div>

      {{-- Computador: status (chips com contagem) e finalidade (menu de várias escolhas) numa linha.
           Celular: ficam na janela aberta pelo botão "Filtros" (abaixo), para não encher a tela. --}}
      <div class="mb-6 md:mt-5">
        <div id="filtros-linha" class="flex flex-wrap items-center gap-2 max-md:hidden">
          <fieldset class="flex flex-wrap gap-2">
            <legend class="sr-only">Filtrar por status</legend>
            @foreach (['' => ['Todos', 'todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $s, $contagens[$s]]])->all() as $valor => [$rotulo, $chave, $contagem])
              <label class="group relative shrink-0">
                <input type="radio" name="status" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
                <span class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold text-slate-700 peer-not-checked:hover:border-primary-300 peer-checked:border-transparent peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                  {{ $rotulo }}
                  <span id="contador_{{ $chave }}" class="rounded bg-slate-100 px-1.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $contagem }}</span>
                </span>
              </label>
            @endforeach

            {{-- Balanço de hash (só quem edita projetos): separado dos status por um fio, mesmo estilo de chip. --}}
            @if ($concluidosSemHash !== null)
              <span aria-hidden="true" class="mx-0.5 h-5 w-px self-center bg-slate-200"></span>
              <label class="group relative shrink-0">
                <input type="radio" name="status" value="{{ \App\Models\Projeto::FILTRO_SEM_HASH }}" wire:model.live="status" @checked($status === \App\Models\Projeto::FILTRO_SEM_HASH) class="peer sr-only">
                <span class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold text-slate-700 peer-not-checked:hover:border-primary-300 peer-checked:border-transparent peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                  {{ \App\Models\Projeto::ROTULO_FILTRO_SEM_HASH }}
                  <span id="contador_sem_hash" class="rounded bg-slate-100 px-1.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $concluidosSemHash }}</span>
                </span>
              </label>
            @endif
          </fieldset>

          {{-- Finalidade: várias de uma vez, num menu para não alongar a barra de filtros. --}}
          <details id="filtro-finalidade" class="group relative shrink-0" x-data x-on:click.outside="$el.removeAttribute('open')">
            <summary class="inline-flex h-8 cursor-pointer list-none items-center gap-1.5 rounded-md border px-3 text-[0.8125rem] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden {{ $finalidades ? 'border-transparent bg-primary-100 text-primary-700' : 'border-slate-200 bg-white text-slate-700 hover:border-primary-300' }}">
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

        {{-- Janela de filtros (celular): sobe de baixo, aplica na hora e "Ver N projetos" fecha. --}}
        <div x-show="filtros" x-cloak x-bind:data-trava-rolagem="filtros" class="fixed inset-0 z-40 md:hidden">
          <div class="absolute inset-0 bg-slate-950/50" x-on:click="filtros = false" aria-hidden="true"></div>
          <div id="filtros-movel" role="dialog" aria-modal="true" aria-labelledby="filtros-movel-titulo"
               class="absolute inset-x-0 bottom-0 flex max-h-[85dvh] flex-col rounded-t-xl border-t border-slate-200 bg-white shadow-[0_-8px_24px_rgba(15,23,43,0.18)]">
            <div class="flex items-start justify-between gap-4 px-5 pt-5">
              <div>
                <span class="sobretitulo">Semestre {{ $quadro }}</span>
                <h2 id="filtros-movel-titulo" class="mt-1 text-xl font-extrabold text-slate-900">Filtros</h2>
              </div>
              <button type="button" x-on:click="filtros = false" aria-label="Fechar filtros" class="botao-icone -mt-1 -mr-2">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
              </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-4">
              <fieldset>
                <legend class="mb-2 text-xs font-bold tracking-wide text-slate-600 uppercase">Status</legend>
                <div class="flex flex-wrap gap-2">
                  @foreach (['' => ['Todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $contagens[$s]]])->all() as $valor => [$rotulo, $contagem])
                    <label class="group relative shrink-0">
                      <input type="radio" name="status_movel" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
                      <span class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold text-slate-700 peer-checked:border-primary peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                        {{ $rotulo }}
                        <span class="rounded bg-slate-100 px-1.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $contagem }}</span>
                      </span>
                    </label>
                  @endforeach

                  {{-- Balanço de hash: numa linha própria, depois de um fio. --}}
                  @if ($concluidosSemHash !== null)
                    <span aria-hidden="true" class="h-px basis-full bg-slate-200"></span>
                    <label class="group relative shrink-0">
                      <input type="radio" name="status_movel" value="{{ \App\Models\Projeto::FILTRO_SEM_HASH }}" wire:model.live="status" @checked($status === \App\Models\Projeto::FILTRO_SEM_HASH) class="peer sr-only">
                      <span class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold text-slate-700 peer-checked:border-primary peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                        {{ \App\Models\Projeto::ROTULO_FILTRO_SEM_HASH }}
                        <span class="rounded bg-slate-100 px-1.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $concluidosSemHash }}</span>
                      </span>
                    </label>
                  @endif
                </div>
              </fieldset>

              <fieldset>
                <legend class="mb-2 text-xs font-bold tracking-wide text-slate-600 uppercase">Finalidade</legend>
                <div class="divide-y divide-slate-200 rounded-md border border-slate-200">
                  @foreach ($rotulosFinalidade as $chave => $rotulo)
                    <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm text-slate-700 has-checked:bg-primary-50 has-checked:text-primary-700">
                      <input type="checkbox" name="finalidade_movel[]" value="{{ $chave }}" wire:model.live="finalidades" @checked(in_array($chave, $finalidades, true)) class="size-4 rounded border-slate-300 accent-primary">
                      {{ $rotulo }}
                    </label>
                  @endforeach
                </div>
                <p class="mt-1.5 text-xs text-slate-600">Nenhuma marcada mostra todas.</p>
              </fieldset>
            </div>

            <div class="flex gap-2 border-t border-slate-200 px-5 py-4">
              <button type="button" wire:click="limparFiltros" class="botao-secundario cursor-pointer disabled:cursor-default disabled:opacity-50" @disabled(! $filtrosAtivos)>Limpar</button>
              <button type="button" id="ver-projetos" x-on:click="filtros = false" class="botao-acao flex-1 cursor-pointer">
                Ver {{ $exportaveis }} {{ $exportaveis === 1 ? 'projeto' : 'projetos' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    @if ($visao === 'etapas')
      {{-- Etapas: entre os filtros e o quadro, a legenda das cores das etapas. --}}
      <div id="indicadores-kanban" aria-hidden="true" class="flex shrink-0 flex-wrap gap-x-4 gap-y-2 px-4 pb-3 text-xs text-slate-600 md:px-8">
        <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-primary"></i>Etapa atual</span>
        <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-accent"></i>Em revisão</span>
        <span class="flex items-center gap-1.5"><i class="h-[3px] w-3 bg-emerald-700"></i>Etapa concluída</span>
      </div>
      @include('quadro.kanban')
    @else
      @include('quadro.tabela')
    @endif

    @include('quadro.painel')
    @include('quadro.busca')
  </main>
  </div>
</div>
