@php
  $filtros = $this->filtros();
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $semestreVigente = \App\Models\Quadro::semestrePara(today());
  $total = array_sum($contagens);
  $registrados = $contagens['registrado'];
@endphp
{{-- Área "Acompanhar publicação" (registro de software): mesma moldura do quadro de desenvolvimento
     (menu lateral, cabeçalho, busca, Tabela/Etapas), com os concluídos do semestre. Etapas no computador:
     a página tem a altura da tela e as colunas rolam por dentro. --}}
<div class="flex min-h-dvh {{ $visao === 'etapas' ? 'md:h-dvh' : '' }}" x-data="{ menu: false, novoSemestre: false, exportar: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false">
  @include('partials.menu-lateral', ['area' => 'registro'])
  @php $filtrosExportacao = collect($filtros)->only(['q', 'etapa'])->all(); @endphp
  @include('partials.janela-exportar', [
    'rota' => 'quadros.registro.exportar', 'parametros' => ['quadro' => $quadro, ...$filtrosExportacao],
    'exportaveis' => $exportaveis, 'total' => $total, 'descricao' => \App\Planilhas\ColunasProjeto::descreverFiltros($filtrosExportacao),
  ])

  <div class="flex min-w-0 flex-1 flex-col md:min-h-0">
  <header class="border-b border-slate-200 bg-white">
    <div class="flex items-center justify-between gap-3 px-4 py-3 md:h-[5.5rem] md:px-8 md:py-0">
      <div class="flex min-w-0 items-center gap-2">
        <button type="button" x-on:click="menu = true" aria-controls="menu-lateral" aria-label="Abrir menu de semestres" class="botao-icone -ml-2 md:hidden">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
        </button>
        @include('partials.marca')
      </div>
      {{-- Computador: as ações à vista. Celular: no menu ⋯. --}}
      <div class="hidden items-center gap-2 md:flex">
        <button type="button" aria-haspopup="dialog" aria-controls="janela-exportar" x-on:click="exportar = true" class="botao-secundario h-9 cursor-pointer px-3 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
          Exportar
        </button>
        <span class="mx-1.5 h-6 w-px bg-slate-200" aria-hidden="true"></span>
        @include('partials.alternar-tema')
      </div>
      @include('partials.menu-acoes')
    </div>
  </header>

  <main class="mx-auto flex w-full max-w-[118.75rem] flex-1 flex-col pt-6 md:min-h-0 md:pt-7">
    <div class="flex flex-col px-4 md:px-8">
      @include('partials.aviso-semestre', ['rotaVigente' => 'registro'])

      <div class="flex flex-wrap items-end justify-between gap-x-5 gap-y-2">
        <div>
          <span class="sobretitulo">Acompanhar publicação</span>
          <h1 class="mt-1 text-[1.75rem] leading-tight font-extrabold tracking-tight text-slate-900">Semestre {{ $quadro }}</h1>
          <p id="resumo-registro" class="mt-2 flex items-center gap-2 text-[0.8125rem] text-slate-600">
            <span>{{ $total }} {{ $total === 1 ? 'projeto' : 'projetos' }} no registro</span><span aria-hidden="true">·</span>
            <span class="size-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
            <span>{{ $registrados }} {{ $registrados === 1 ? 'registrado' : 'registrados' }}</span>
          </p>
        </div>
        <p class="hidden max-w-sm text-right text-xs text-slate-600 sm:block">
          Projetos concluídos no desenvolvimento entram aqui para o registro de software no INPI.
        </p>
      </div>

      <div class="mt-7 flex flex-col gap-3 border-b border-slate-200 pb-5 md:flex-row md:items-center md:justify-between">
        <form method="get" action="{{ route('quadros.registro', $quadro) }}" role="search" class="w-full md:w-[min(42rem,60vw)]">
          <div class="relative flex h-12 w-full items-center overflow-hidden rounded-md border border-slate-200 bg-white transition-shadow focus-within:border-primary-300 focus-within:ring-3 focus-within:ring-primary-100">
            <label for="q" class="sr-only">Buscar no registro deste semestre</label>
            <img src="{{ asset('icones/busca.svg') }}" alt="" width="15" height="15" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
            <input type="search" id="q" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Buscar no registro…" autocomplete="off"
                   class="h-full w-full border-0 bg-transparent pr-2 pl-9 text-[0.8125rem] text-slate-900 placeholder:text-slate-500 focus:outline-none">
          </div>
          @if ($etapa !== '')<input type="hidden" name="etapa" value="{{ $etapa }}">@endif
          @if ($visao === 'etapas')<input type="hidden" name="visao" value="etapas">@endif
        </form>

        <div role="radiogroup" aria-label="Modo de visualização" class="inline-flex self-start rounded-md border border-slate-200 bg-white p-0.5 md:self-auto">
          @foreach (['tabela' => 'Tabela', 'etapas' => 'Etapas'] as $chave => $rotulo)
            @php $ativa = $visao === $chave; @endphp
            <a href="{{ route('quadros.registro', ['quadro' => $quadro, ...collect($filtros)->except('visao')->all(), ...($chave === 'etapas' ? ['visao' => 'etapas'] : [])]) }}"
               role="radio" aria-checked="{{ $ativa ? 'true' : 'false' }}" wire:click.prevent="mudarVisao('{{ $chave }}')"
               class="inline-flex h-8 items-center gap-1.5 rounded px-3 text-[0.8125rem] font-semibold focus-visible:outline-2 focus-visible:outline-primary {{ $ativa ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100' }}">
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

      {{-- Tabela: filtro pela etapa do registro (nas Etapas cada coluna já é uma etapa). Rola de lado no celular. --}}
      @if ($visao === 'tabela')
        <fieldset id="filtro-etapa-registro" class="-mx-4 mt-5 min-w-0 mb-6 flex gap-2 overflow-x-auto px-4 [scrollbar-width:thin] md:mx-0 md:flex-wrap md:px-0">
          <legend class="sr-only">Filtrar pela etapa do registro</legend>
          @foreach (['' => ['Todas', 'todas', $total]] + collect(\App\Models\Projeto::ROTULOS_ETAPA_REGISTRO)->mapWithKeys(fn ($rotulo, $chave) => [$chave => [$rotulo, $chave, $contagens[$chave]]])->all() as $valor => [$rotulo, $chave, $contagem])
            <label class="group relative shrink-0">
              <input type="radio" name="etapa" value="{{ $valor }}" wire:model.live="etapa" @checked($etapa === (string) $valor) class="peer sr-only">
              <span class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold whitespace-nowrap text-slate-700 peer-not-checked:hover:border-primary-300 peer-checked:border-transparent peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                {{ $rotulo }}
                <span id="contador_registro_{{ $chave }}" class="rounded bg-slate-100 px-1.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums group-has-checked:bg-primary-50 group-has-checked:text-primary-700">{{ $contagem }}</span>
              </span>
            </label>
          @endforeach
        </fieldset>
      @else
        <div class="mb-6"></div>
      @endif
    </div>

    @if ($visao === 'etapas')
      @include('registro.kanban')
    @else
      @include('registro.tabela')
    @endif

    @include('quadro.busca', ['area' => 'registro'])
  </main>
  </div>
</div>
