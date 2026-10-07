@php
  $filtros = $this->filtros();
  $filtrosExportacao = collect($filtros)->only(['q', 'status', 'finalidade', 'sort', 'dir'])->all();
  $rotulosFinalidade = [...\App\Models\Projeto::ROTULOS_FINALIDADE, \App\Models\Projeto::FILTRO_SEM_FINALIDADE => 'Não informada'];
  $resumoFinalidade = match (count($finalidades)) { 0 => 'todas', 1 => $rotulosFinalidade[$finalidades[0]], default => count($finalidades).' selecionadas' };
  $colunaOrdenada = $this->colunaOrdenada();
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $vigente = $quadros->first();
  $total = array_sum($contagens);
  $menu = 'flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-zinc-700 hover:bg-primary-50 hover:text-primary-700 focus-visible:bg-primary-50 focus-visible:outline-none';
@endphp
<div class="flex min-h-dvh flex-col">
  <header class="bg-primary">
    <div class="flex flex-wrap items-center justify-between gap-4 px-4 pt-4 md:px-8 md:pt-5">
      @include('partials.marca')

      <div class="grid w-full grid-cols-[1fr_1fr_auto] gap-2 sm:flex sm:w-auto sm:items-center">
        {{-- Importar / Exportar: menus nativos (<details>), funcionam sem JS. --}}
        <details class="group relative" x-data x-on:click.outside="$el.removeAttribute('open')">
          <summary class="inline-flex h-10 w-full cursor-pointer list-none items-center justify-center gap-2 rounded-md border border-white/25 px-3 text-sm font-semibold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-accent [&::-webkit-details-marker]:hidden">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
            Exportar
          </summary>
          <div class="absolute left-0 z-30 mt-2 w-60 sm:right-0 sm:left-auto overflow-hidden rounded-lg border border-zinc-200 bg-white py-1 shadow-[0_8px_24px_rgba(17,32,65,0.16)]">
            <p class="px-3 pt-1.5 pb-1 text-xs text-zinc-500">Projetos de {{ $quadro }}{{ $q !== '' || $status !== '' || $finalidade !== '' ? ', com os filtros atuais' : '' }}</p>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'xlsx', ...$filtrosExportacao]) }}" class="{{ $menu }}">Planilha do Excel (.xlsx)</a>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', ...$filtrosExportacao]) }}" class="{{ $menu }}">CSV (.csv)</a>
            <a href="{{ route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'pdf', ...$filtrosExportacao]) }}" class="{{ $menu }}">PDF para imprimir (.pdf)</a>
          </div>
        </details>

        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'importar']) }}" wire:click.prevent="importar"
           class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-white/25 px-3 text-sm font-semibold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-accent">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10V2m0 0L5 5m3-3 3 3M3 12v1.5h10V12"/></svg>
          Importar
        </a>

        @include('partials.alternar-tema')

        <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo']) }}" wire:click.prevent="novo"
           class="order-first col-span-3 inline-flex h-10 items-center justify-center gap-1.5 rounded-md bg-accent px-4 text-sm font-bold text-accent-900 shadow-sm hover:bg-accent-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:order-none">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo projeto
        </a>
      </div>
    </div>

    {{-- Semestres como abas de pasta: a ativa se funde com a página. --}}
    <nav aria-label="Semestres" class="mt-5 overflow-x-auto px-4 [scrollbar-width:none] md:px-8 [&::-webkit-scrollbar]:hidden">
      <ul class="flex items-end gap-1">
        @foreach ($quadros as $opcao)
          @php $atual = $opcao->is($quadro); @endphp
          <li wire:key="aba-{{ $opcao->id }}">
            <a href="{{ route('quadros.show', $opcao) }}" @if ($atual) aria-current="page" @endif
               class="flex items-center gap-2 rounded-t-lg px-4 font-semibold whitespace-nowrap tabular-nums focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent {{ $atual ? 'bg-zinc-50 py-3 text-primary' : 'py-2 text-white/85 hover:bg-white/10 hover:text-white' }}">
              {{ $opcao }}
              @if ($loop->first)<span class="sr-only">(vigente)</span>@endif
              <span class="rounded-full px-1.5 text-xs font-bold {{ $atual ? 'bg-accent text-accent-900' : 'bg-white/15 text-white' }}">{{ $opcao->projetos_count }}</span>
            </a>
          </li>
        @endforeach
        <li>
          <form method="post" action="{{ route('quadros.store') }}"
                onsubmit="return confirm('Criar o semestre {{ $proximo }}? Os projetos de {{ $vigente }} continuam no histórico.')">
            @csrf
            <input type="hidden" name="semestre" value="{{ $proximo }}">
            <button type="submit" class="flex cursor-pointer items-center gap-1 rounded-t-lg px-3 py-2 text-sm font-semibold whitespace-nowrap text-white/85 hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent">
              <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
              Novo semestre <span class="font-normal text-white/70">({{ $proximo }})</span>
            </button>
          </form>
        </li>
      </ul>
    </nav>
  </header>

  @include('partials.flash')
  @if ($aviso !== '')
    <div role="status" class="px-4 pt-4 sm:px-8">
      <p class="rounded-md bg-primary-100 px-4 py-2 text-sm text-primary-700">{{ $aviso }}</p>
    </div>
  @endif

  <main class="flex flex-1 flex-col gap-5 pt-6">
    <div class="flex flex-col gap-4 px-4 md:px-8">
      @unless ($quadro->is($vigente))
        <p class="rounded-md border border-accent bg-accent-100 px-4 py-2 text-sm text-accent-900">
          Você está vendo o semestre <strong>{{ $quadro }}</strong>, que já passou.
          <a href="{{ route('raiz') }}" class="font-semibold underline">Ir para o vigente</a>
        </p>
      @endunless

      <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
          <h1 class="text-3xl font-extrabold tracking-tight text-zinc-900">Semestre {{ $quadro }}</h1>
          <p id="resumo-semestre" class="mt-1 text-sm text-zinc-600">
            {{ $total }} {{ $total === 1 ? 'projeto' : 'projetos' }}, {{ $contagens['concluido'] }} {{ $contagens['concluido'] === 1 ? 'concluído' : 'concluídos' }}
          </p>
        </div>

        {{-- Busca: aplicada na hora pelo Livewire (sem JS, o formulário GET faz o mesmo). O alcance ao
             lado troca entre este semestre e a busca em todos, levando o termo junto. --}}
        <form method="get" action="{{ route('quadros.show', $quadro) }}" role="search" class="w-full lg:w-[30rem]">
          <div class="flex h-10 w-full overflow-hidden rounded-md border border-zinc-200 bg-white focus-within:border-primary focus-within:outline-2 focus-within:outline-primary">
            <div class="relative min-w-0 flex-1">
              <label for="q" class="sr-only">Buscar projeto</label>
              <img src="{{ asset('icones/busca.svg') }}" alt="" width="16" height="16" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
              <input type="search" id="q" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Projeto, professor ou dev" autocomplete="off"
                     class="h-full w-full border-0 bg-transparent pr-2 pl-9 text-sm text-zinc-900 placeholder:text-zinc-500 focus:outline-none">
            </div>
            @include('partials.escopo-busca')
          </div>
          @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
          @if ($sort !== '')<input type="hidden" name="sort" value="{{ $sort }}">@endif
          @if ($dir !== '')<input type="hidden" name="dir" value="{{ $dir }}">@endif
        </form>
      </div>

      {{-- Computador: status e finalidade numa linha. Celular: um botão "Filtros" abre uma telinha com
           os dois, para a barra não ficar cheia; Tabela/Etapas fica sempre à direita. --}}
      @php $filtrosAtivos = ($status !== '' ? 1 : 0) + count($finalidades); @endphp
      <div class="flex items-center gap-2" x-data="{ filtrosAbertos: false }" x-on:keydown.escape.window="filtrosAbertos = false">
        <div id="filtros-linha" class="hidden md:flex md:flex-wrap md:items-center md:gap-2">
          <fieldset class="flex flex-wrap gap-2">
            <legend class="sr-only">Filtrar por status</legend>
            @foreach (['' => ['Todos', 'todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $s, $contagens[$s]]])->all() as $valor => [$rotulo, $chave, $contagem])
              <label class="group shrink-0">
                <input type="radio" name="status" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
                <span class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-3 text-[13px] font-semibold text-zinc-600 hover:border-primary-300 hover:text-zinc-900 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                  {{ $rotulo }}
                  <span id="contador_{{ $chave }}" class="rounded-[10px] bg-zinc-100 px-1.5 py-px text-[11px] font-bold text-zinc-600 group-has-checked:bg-white/20 group-has-checked:text-white">{{ $contagem }}</span>
                </span>
              </label>
            @endforeach
          </fieldset>

          {{-- Finalidade: várias de uma vez, num menu para não alongar a barra de filtros. --}}
          <details id="filtro-finalidade" class="group relative shrink-0" x-data x-on:click.outside="$el.removeAttribute('open')">
            <summary class="inline-flex h-8 cursor-pointer list-none items-center gap-1.5 rounded-full border px-3 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden {{ $finalidades ? 'border-primary bg-primary-50 text-primary-700' : 'border-zinc-200 bg-white text-zinc-600 hover:border-primary-300' }}">
              Finalidade: {{ $resumoFinalidade }}
              <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="12" height="12">
            </summary>
            <fieldset class="absolute left-0 z-30 mt-2 w-60 rounded-lg border border-zinc-200 bg-white p-2 shadow-[0_8px_24px_rgba(17,32,65,0.16)]">
              <legend class="sr-only">Filtrar por finalidade</legend>
              @foreach ($rotulosFinalidade as $chave => $rotulo)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 text-sm text-zinc-700 hover:bg-primary-50">
                  <input type="checkbox" name="finalidade[]" value="{{ $chave }}" wire:model.live="finalidades" @checked(in_array($chave, $finalidades, true))
                         class="size-4 rounded border-zinc-300 accent-primary">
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
                class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border px-3 text-sm font-semibold md:hidden {{ $filtrosAtivos ? 'border-primary bg-primary-50 text-primary-700' : 'border-zinc-200 bg-white text-zinc-700' }}">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2 4h12M4.5 8h7M7 12h2"/></svg>
          Filtros
          @if ($filtrosAtivos)
            <span class="quantidade rounded-full bg-primary px-1.5 text-xs font-bold text-white">{{ $filtrosAtivos }}</span>
          @endif
        </button>

        <div role="radiogroup" aria-label="Modo de visualização" class="ml-auto inline-flex rounded-md border border-zinc-200 bg-white p-0.5">
          @foreach (['tabela' => 'Tabela', 'etapas' => 'Etapas'] as $chave => $rotulo)
            @php $ativa = $visao === $chave; @endphp
            <a href="{{ route('quadros.show', ['quadro' => $quadro, ...collect($filtros)->except(['visao', 'page'])->all(), ...($chave === 'etapas' ? ['visao' => 'etapas'] : [])]) }}"
               role="radio" aria-checked="{{ $ativa ? 'true' : 'false' }}" wire:click.prevent="mudarVisao('{{ $chave }}')"
               class="inline-flex h-8 items-center gap-1.5 rounded px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-primary {{ $ativa ? 'bg-primary text-white' : 'text-zinc-600 hover:text-zinc-900' }}">
              @if ($chave === 'etapas')
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="3.5" height="11" rx="1"/><rect x="6.25" y="2.5" width="3.5" height="7" rx="1"/><rect x="11" y="2.5" width="3.5" height="9" rx="1"/></svg>
              @else
                <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="1.5" y="2.5" width="13" height="11" rx="1.5"/><path d="M1.5 6.5h13M1.5 10h13M6 6.5v7"/></svg>
              @endif
              {{ $rotulo }}
            </a>
          @endforeach
        </div>

        {{-- Telinha de filtros (celular): sobe de baixo, aplica na hora e "Ver projetos" fecha. --}}
        <div x-show="filtrosAbertos" x-cloak class="fixed inset-0 z-40 md:hidden">
          <div class="absolute inset-0 bg-primary-900/40" x-on:click="filtrosAbertos = false" aria-hidden="true"></div>
          <div id="filtros-movel" role="dialog" aria-modal="true" aria-labelledby="filtros-movel-titulo"
               class="absolute inset-x-0 bottom-0 flex max-h-[85dvh] flex-col rounded-t-2xl bg-white shadow-[0_-8px_24px_rgba(17,32,65,0.18)]">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
              <h2 id="filtros-movel-titulo" class="text-lg font-bold text-zinc-900">Filtros</h2>
              <button type="button" x-on:click="filtrosAbertos = false" aria-label="Fechar filtros" class="cursor-pointer rounded-lg p-2 text-zinc-600 hover:bg-zinc-100">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
              </button>
            </div>

            <div class="flex-1 space-y-6 overflow-y-auto px-5 py-4">
              <fieldset>
                <legend class="mb-2 text-sm font-semibold text-zinc-900">Status</legend>
                <div class="divide-y divide-zinc-100 rounded-lg border border-zinc-200">
                  @foreach (['' => ['Todos', $total]] + collect(\App\Models\Projeto::STATUS)->mapWithKeys(fn ($s) => [$s => [\App\Models\Projeto::rotuloDoStatus($s), $contagens[$s]]])->all() as $valor => [$rotulo, $contagem])
                    <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm text-zinc-800 has-checked:bg-primary-50">
                      <input type="radio" name="status_movel" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="size-4 accent-primary">
                      <span class="flex-1">{{ $rotulo }}</span>
                      <span class="text-xs font-semibold text-zinc-500 tabular-nums">{{ $contagem }}</span>
                    </label>
                  @endforeach
                </div>
              </fieldset>

              <fieldset>
                <legend class="mb-2 text-sm font-semibold text-zinc-900">Finalidade</legend>
                <div class="divide-y divide-zinc-100 rounded-lg border border-zinc-200">
                  @foreach ($rotulosFinalidade as $chave => $rotulo)
                    <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm text-zinc-800 has-checked:bg-primary-50">
                      <input type="checkbox" name="finalidade_movel[]" value="{{ $chave }}" wire:model.live="finalidades" @checked(in_array($chave, $finalidades, true)) class="size-4 accent-primary">
                      {{ $rotulo }}
                    </label>
                  @endforeach
                </div>
                <p class="mt-1.5 text-xs text-zinc-500">Nenhuma marcada mostra todas.</p>
              </fieldset>
            </div>

            <div class="flex gap-2 border-t border-zinc-100 px-5 py-4">
              <button type="button" wire:click="limparFiltros" class="botao-secundario cursor-pointer" @disabled(! $filtrosAtivos)>Limpar</button>
              <button type="button" x-on:click="filtrosAbertos = false" class="botao-primario flex-1 cursor-pointer">Ver projetos</button>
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
  </main>
</div>
