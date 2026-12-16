@php
  use App\Models\Publicacao;

  // O menu lateral é o mesmo das outras áreas (leva ao semestre vigente). App\Livewire\Publicacoes não manda
  // $quadro/$quadros, então saem daqui, como no painel de dados e em usuarios-permissoes.
  $quadro = \App\Models\Quadro::vigenteOuCriar();
  $quadros = \App\Models\Quadro::doMenu(auth()->user(), $quadro);
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $semestreVigente = \App\Models\Quadro::semestrePara(today());

  $semestreFiltrado = ctype_digit($semestre) ? $semestres->firstWhere('id', (int) $semestre) : null;
  $filtrado = $semestreFiltrado !== null || $q !== '';
  $contagem = fn (int $n) => $n === 1 ? '1 projeto concluído' : "{$n} projetos concluídos";
  $parametros = array_filter(['semestre' => $semestreFiltrado?->id, 'q' => $q !== '' ? $q : null]);
  // Link do nome: abre o detalhe por cima da aba mantendo filtros e página (sem JS, recarrega na mesma tela).
  $paginaAtual = (int) $page > 1 ? ['page' => (int) $page] : [];
  $descricaoFiltros = collect([
      $semestreFiltrado ? "semestre {$semestreFiltrado->semestre}" : null,
      $q !== '' ? "busca “{$q}”" : null,
  ])->filter()->implode(' e ');
  $formatos = [
      'xlsx' => ['Planilha do Excel', '.xlsx', 'M4 3.5h8l3 3V16a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 4 16V4a.5.5 0 0 1 .5-.5ZM7 9.5h6M7 12h6M7 14.5h4'],
      'pdf' => ['PDF para impressão', '.pdf', 'M4 3.5h8l3 3V16a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 4 16V4a.5.5 0 0 1 .5-.5ZM7 10h6M7 12.5h6M7 15h3'],
  ];
  $opcaoFormato = 'relative flex cursor-pointer items-center gap-3 rounded-md border border-slate-200 px-3.5 py-3 text-slate-700 hover:border-primary-300 has-checked:border-primary has-checked:bg-primary-50 has-checked:text-primary-700 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary';

  // Colunas da tabela (computador). No celular cada projeto é um cartão com as mesmas informações. A última
  // coluna cabe Cancelar e Salvar lado a lado na linha em edição; fora dela leva só o "Editar", à direita.
  $colunas = 'lg:grid-cols-[minmax(0,1.7fr)_4.75rem_repeat(4,minmax(0,1fr))_11rem]';
  $campos = [...Publicacao::PLATAFORMAS, 'registro' => 'Registro'];
@endphp
{{-- Publicações (App\Livewire\Publicacoes, só CITEC): os projetos concluídos de todos os semestres e como cada
     um foi publicado (Android, iOS, Web) e registrado no INPI. Mesma moldura do painel de dados. Edição por
     linha: "Editar" abre, no lugar das quatro situações, as listas de seleção (motivo e número só aparecem
     quando a situação pede); Salvar/Cancelar fecham. Filtros (semestre e busca) na URL; a exportação segue
     os filtros da tela. O nome do projeto abre o detalhe (?projeto=) por cima da aba, na mesma janela do quadro,
     sem editar/transferir/excluir. --}}
<div class="flex min-h-dvh" x-data="{ menu: false, novoSemestre: false, exportar: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false; exportar = false">
  @include('partials.menu-lateral', ['area' => 'publicacoes'])

  {{-- Janela "Exportar publicações": o mesmo desenho da janela de exportar do quadro, com PDF e Excel.
       Sem JS, "Baixar arquivo" baixa o Excel. --}}
  <div x-show="exportar" x-cloak x-bind:data-trava-rolagem="exportar" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-950/50" x-on:click="exportar = false" aria-hidden="true"></div>
    <div id="janela-exportar" role="dialog" aria-modal="true" aria-labelledby="janela-exportar-titulo" x-data="{ formato: 'xlsx' }"
         x-effect="if (exportar) $nextTick(() => $refs['formato_' + formato].focus())"
         class="relative flex max-h-[calc(100dvh-2rem)] w-full max-w-[30rem] flex-col overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-[0_24px_64px_rgba(15,23,43,0.25)]">
      <div class="px-6 pt-6 sm:px-7">
        <div class="flex items-start justify-between gap-4">
          <div>
            <span class="sobretitulo">Arquivos</span>
            <h2 id="janela-exportar-titulo" class="mt-1 text-xl font-extrabold text-slate-900">Exportar publicações</h2>
          </div>
          <button type="button" x-on:click="exportar = false" aria-label="Fechar" class="botao-icone -mt-1 -mr-2">
            <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
          </button>
        </div>
        <p data-aviso-exportacao class="mt-1 text-[0.8125rem] leading-relaxed text-slate-600">
          @if ($exportaveis === 0)
            Nenhum projeto concluído para exportar{{ $filtrado ? " com {$descricaoFiltros}" : '' }}.
          @elseif ($filtrado)
            Vai exportar <strong class="text-slate-900">{{ $contagem($exportaveis) }}</strong>, filtrados por {{ $descricaoFiltros }}.
          @else
            Vai exportar <strong class="text-slate-900">{{ $exportaveis === 1 ? 'o 1 projeto concluído' : "os {$exportaveis} projetos concluídos" }}</strong> de todos os semestres.
          @endif
        </p>
      </div>

      <div class="px-6 py-5 sm:px-7">
        <fieldset>
          <legend class="mb-2 text-sm font-semibold text-slate-900">Formato do arquivo</legend>
          <div class="space-y-2">
            @foreach ($formatos as $formato => [$rotulo, $extensao, $icone])
              <label class="{{ $opcaoFormato }}">
                <input type="radio" name="formato" value="{{ $formato }}" x-model="formato" x-ref="formato_{{ $formato }}" @checked($formato === 'xlsx') class="sr-only"
                       data-endereco="{{ route('publicacoes.exportar', ['formato' => $formato, ...$parametros]) }}">
                <svg aria-hidden="true" class="size-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icone }}"/></svg>
                <span class="flex-1 text-sm font-semibold">{{ $rotulo }}</span>
                <span class="text-xs font-semibold text-slate-500">{{ $extensao }}</span>
              </label>
            @endforeach
          </div>
        </fieldset>
      </div>

      <div class="mt-auto flex gap-3 border-t border-slate-100 px-6 py-4 sm:px-7">
        <button type="button" x-on:click="exportar = false" class="botao-secundario flex-1 cursor-pointer">Cancelar</button>
        @if ($exportaveis > 0)
          <a id="baixar-exportacao" href="{{ route('publicacoes.exportar', ['formato' => 'xlsx', ...$parametros]) }}" x-bind:href="$refs['formato_' + formato].dataset.endereco"
             x-on:click="setTimeout(() => exportar = false)" class="botao-acao flex-1">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
            Baixar arquivo
          </a>
        @else
          <span id="baixar-exportacao" aria-disabled="true" class="inline-flex flex-1 cursor-not-allowed items-center justify-center gap-1.5 rounded-md bg-slate-100 px-4 py-2 text-sm font-bold text-slate-500">Baixar arquivo</span>
        @endif
      </div>
    </div>
  </div>

  <div class="flex min-w-0 flex-1 flex-col">
  <header class="border-b border-slate-200 bg-white">
    <div class="flex items-center justify-between gap-3 px-4 py-3 md:h-[5.5rem] md:px-8 md:py-0">
      <div class="flex min-w-0 items-center gap-2">
        <button type="button" x-on:click="menu = true" aria-controls="menu-lateral" aria-label="Abrir menu" class="botao-icone -ml-2 md:hidden">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
        </button>
        @include('partials.marca')
      </div>

      {{-- Computador: Exportar e tema à vista. Celular: no menu ⋯. --}}
      <div class="hidden items-center gap-2 md:flex">
        <button type="button" aria-haspopup="dialog" aria-controls="janela-exportar" x-on:click="exportar = true" class="botao-secundario h-9 cursor-pointer px-3 py-0">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10V2m0 0L5 5m3-3 3 3M3 12v1.5h10V12"/></svg>
          Exportar
        </button>
        <span class="mx-1.5 h-6 w-px bg-slate-200" aria-hidden="true"></span>
        @include('partials.alternar-tema')
      </div>
      @include('partials.menu-acoes', ['exportar' => true])
    </div>
  </header>

  <main id="publicacoes" class="mx-auto flex w-full max-w-[90rem] flex-1 flex-col px-4 pt-6 pb-12 md:px-8 md:pt-7">
    <div>
      <h1 class="text-[1.75rem] leading-tight font-extrabold tracking-tight text-slate-900">Publicações</h1>
      <p class="mt-1 max-w-[42rem] text-[0.8125rem] text-slate-600">Os projetos concluídos, como saíram nas lojas e na web e em que pé está o registro no INPI.</p>
      <p id="publicacoes-contagem" class="mt-3 flex items-center gap-1.5 text-[0.8125rem] font-semibold text-slate-700" aria-live="polite">
        <span aria-hidden="true" class="size-2 rounded-full bg-emerald-600"></span>
        <span class="tabular-nums">{{ $contagem($exportaveis) }}</span>
        <span class="font-normal text-slate-600">· {{ $semestreFiltrado ? "em {$semestreFiltrado->semestre}" : 'em todos os semestres' }}</span>
      </p>
    </div>

    {{-- Filtros: busca no nome (aplicada na hora; sem JS, o formulário GET faz o mesmo) e semestre. --}}
    <div class="mt-6 flex flex-col gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-center">
      <form method="get" action="{{ route('publicacoes') }}" role="search" class="min-w-0 flex-1 sm:max-w-[32rem]">
        <div class="relative flex h-11 items-center rounded-md border border-slate-200 bg-white transition-shadow focus-within:border-primary-300 focus-within:ring-3 focus-within:ring-primary-100">
          <label for="busca-publicacoes" class="sr-only">Buscar projeto pelo nome</label>
          <img src="{{ asset('icones/busca.svg') }}" alt="" width="15" height="15" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
          <input type="search" id="busca-publicacoes" name="q" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Buscar projeto…" autocomplete="off"
                 class="h-full w-full border-0 bg-transparent pr-3 pl-9 text-[0.8125rem] text-slate-900 placeholder:text-slate-500 focus:outline-none">
        </div>
        @if ($semestreFiltrado)<input type="hidden" name="semestre" value="{{ $semestreFiltrado->id }}">@endif
      </form>
      <div class="sm:w-52">
        <label for="filtro-semestre" class="sr-only">Semestre</label>
        @include('partials.seletor-lista', [
          'id' => 'filtro-semestre', 'rotulo' => 'Semestre',
          'opcoes' => ['' => 'Todos os semestres'] + $semestres->mapWithKeys(fn ($opcao) => [$opcao->id => $opcao->semestre])->all(),
          'atual' => $semestreFiltrado ? (string) $semestreFiltrado->id : '',
          'acao' => fn ($valor) => "\$set('semestre', '{$valor}')",
          'vazioEscolhido' => true,
          'classe' => 'campo h-11 py-0 font-semibold',
        ])
      </div>
    </div>

    {{-- Lista: cartões no celular, tabela (linhas em grade) a partir do lg. `voltar` devolve o foco ao "Editar"
         da linha que acabou de fechar. --}}
    <section id="publicacoes-lista" aria-label="Projetos concluídos" tabindex="-1" class="mt-5 scroll-mt-4 focus:outline-none"
             x-data="{ voltar: null }"
             x-on:pagina-trocada.window="$nextTick(() => { $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); $el.focus({ preventScroll: true }) })">
      @if ($projetos->isEmpty())
        <div id="publicacoes-vazio" class="flex flex-col items-center rounded-lg border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
          <svg aria-hidden="true" class="size-10 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.5" width="11" height="19" rx="2"/><path d="M12 15V8m0 0-2.5 2.5M12 8l2.5 2.5"/></svg>
          @if ($filtrado)
            <h2 class="mt-3 text-base font-extrabold text-slate-900">Nenhum projeto concluído com esses filtros</h2>
            <p class="mt-1 max-w-sm text-[0.8125rem] text-slate-600">Confira a busca ou escolha outro semestre.</p>
            <a href="{{ route('publicacoes') }}" class="botao-secundario mt-5">Limpar filtros</a>
          @else
            <h2 class="mt-3 text-base font-extrabold text-slate-900">Nenhum projeto concluído ainda</h2>
            <p class="mt-1 max-w-sm text-[0.8125rem] text-slate-600">Os projetos aparecem aqui sozinhos quando concluem a última etapa no quadro.</p>
          @endif
        </div>
      @else
        {{-- Sem overflow-hidden aqui: ele recortava a lista aberta dos seletores da linha em edição. O arredondamento
             vem do cabeçalho (cantos de cima) e da última linha (cantos de baixo), 1px menor por causa da borda. --}}
        <div class="space-y-3 lg:space-y-0 lg:rounded-lg lg:border lg:border-slate-200 lg:bg-white">
          <div aria-hidden="true" class="hidden rounded-t-[calc(var(--radius-lg)-1px)] border-b border-slate-200 bg-slate-100 px-5 py-3 text-[0.6875rem] font-bold tracking-wide text-slate-600 uppercase lg:grid lg:gap-4 {{ $colunas }}">
            <span>Projeto</span><span>Semestre</span>
            @foreach ($campos as $rotulo)<span>{{ $rotulo }}</span>@endforeach
            <span></span>
          </div>

          @foreach ($projetos as $projeto)
            @php
              $publicacao = $projeto->publicacao;
              $emEdicao = $editando === $projeto->id;
            @endphp
            <article id="publicacao-{{ $projeto->id }}" wire:key="publicacao-{{ $projeto->id }}" aria-labelledby="publicacao-{{ $projeto->id }}-nome"
                     class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-lg border p-4 lg:items-start lg:rounded-none lg:border-0 lg:border-b lg:px-5 lg:py-3.5 lg:last:rounded-b-[calc(var(--radius-lg)-1px)] lg:last:border-b-0 {{ $colunas }} {{ $emEdicao ? 'border-primary-300 bg-primary-50 shadow-[inset_3px_0_0_var(--color-primary)]' : 'border-slate-200 bg-white' }}">
              <div class="col-span-2 flex min-w-0 items-start justify-between gap-3 lg:contents">
                <h2 id="publicacao-{{ $projeto->id }}-nome" class="min-w-0 text-sm leading-snug font-bold lg:pt-0.5">
                  <a href="{{ route('publicacoes', [...$parametros, ...$paginaAtual, 'projeto' => $projeto->id]) }}" wire:click.prevent="abrir({{ $projeto->id }})"
                     aria-haspopup="dialog" class="text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $projeto->nome_app ?: $projeto->nome }}@include('projetos.descricao-projeto', ['projeto' => $projeto, 'classe' => 'mt-0.5 text-xs leading-snug'])</a>
                </h2>
                <p class="shrink-0 rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[0.6875rem] font-bold text-slate-600 tabular-nums lg:self-start lg:justify-self-start lg:border-0 lg:bg-transparent lg:px-0 lg:text-[0.8125rem] lg:font-semibold lg:text-slate-700">
                  <span class="sr-only">Semestre </span>{{ $projeto->quadro->semestre }}
                </p>
              </div>

              @if ($emEdicao)
                {{-- Edição da linha: no computador os campos ficam embaixo das colunas de mesmo nome e Cancelar/Salvar
                     na última coluna, na altura dos seletores (um rótulo invisível ocupa o lugar do rótulo dos campos).
                     Motivo/número que aparecem embaixo de um seletor só esticam a própria célula. --}}
                <form wire:submit="salvar" class="col-span-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-5 lg:grid-cols-[repeat(4,minmax(0,1fr))_11rem] lg:items-start lg:gap-4"
                      x-init="$nextTick(() => $el.querySelector('button')?.focus())">
                  @foreach ($campos as $campo => $rotuloCampo)
                    @php
                      $ehRegistro = $campo === 'registro';
                      $extra = $ehRegistro ? 'registro_numero' : "{$campo}_motivo";
                      $mostraExtra = $ehRegistro ? ($form['registro'] ?? null) === 'registrado' : in_array($form[$campo] ?? null, Publicacao::COM_MOTIVO, true);
                      $erroSituacao = $errors->first("form.{$campo}");
                      $erroExtra = $errors->first("form.{$extra}");
                      $pede = $ehRegistro ? "valor === 'registrado'" : "['".implode("','", Publicacao::COM_MOTIVO)."'].includes(valor)";
                    @endphp
                    <div class="min-w-0 space-y-1.5" x-data="{ pediu: false }" wire:key="editar-{{ $projeto->id }}-{{ $campo }}">
                      <label for="form-{{ $campo }}" class="rotulo-campo {{ $erroSituacao ? 'text-red-600' : '' }}">{{ $ehRegistro ? 'Registro (INPI)' : $rotuloCampo }}</label>
                      @include('partials.seletor-lista', [
                        'id' => "form-{$campo}", 'rotulo' => $ehRegistro ? 'Registro (INPI)' : $rotuloCampo,
                        'opcoes' => ['' => 'Em branco', ...($ehRegistro ? Publicacao::REGISTROS : Publicacao::SITUACOES)],
                        'atual' => (string) ($form[$campo] ?? ''),
                        'acao' => fn ($valor) => "\$set('form.{$campo}', '{$valor}')",
                        'aoEscolher' => "pediu = {$pede}",
                        'erro' => (bool) $erroSituacao, 'descricao' => $erroSituacao ? "form-{$campo}-erro" : null,
                        'classe' => 'campo bg-white py-2 '.($erroSituacao ? 'campo-com-erro' : ''),
                      ])
                      @if ($erroSituacao)
                        <p id="form-{{ $campo }}-erro" class="text-xs font-medium text-red-600">{{ $erroSituacao }}</p>
                      @endif

                      @if ($mostraExtra)
                        <div class="space-y-1 pt-1">
                          <label for="form-{{ $extra }}" class="rotulo-campo {{ $erroExtra ? 'text-red-600' : '' }}">{{ $ehRegistro ? 'Número do registro' : 'Motivo (opcional)' }}</label>
                          <input type="text" id="form-{{ $extra }}" wire:model="form.{{ $extra }}" autocomplete="off"
                                 maxlength="{{ $ehRegistro ? Publicacao::MAXIMO_NUMERO : Publicacao::MAXIMO_MOTIVO }}"
                                 placeholder="{{ $ehRegistro ? 'Ex.: BR 51 2024 000565 0' : 'Por que, se souber' }}"
                                 @if ($ehRegistro) aria-required="true" @endif
                                 @if ($erroExtra) aria-invalid="true" aria-describedby="form-{{ $extra }}-erro" @endif
                                 x-init="if (pediu) { pediu = false; $nextTick(() => $el.focus()) }"
                                 class="campo py-2 {{ $ehRegistro ? 'tabular-nums' : '' }} {{ $erroExtra ? 'campo-com-erro' : '' }}">
                          @if ($erroExtra)
                            <p id="form-{{ $extra }}-erro" class="text-xs font-medium text-red-600">{{ $erroExtra }}</p>
                          @endif
                        </div>
                      @endif
                    </div>
                  @endforeach

                  <div class="sm:col-span-2 lg:col-span-1 lg:space-y-1.5">
                    <span aria-hidden="true" class="rotulo-campo invisible hidden lg:block">&nbsp;</span>
                    <div class="flex gap-2 sm:justify-end lg:justify-stretch">
                      <button type="button" wire:click="cancelar" class="botao-secundario flex-1 cursor-pointer py-2 sm:min-w-28 sm:flex-none lg:min-w-0 lg:flex-1 lg:px-2 lg:text-[0.8125rem]/5">Cancelar</button>
                      <button type="submit" wire:loading.attr="disabled" wire:target="salvar" class="botao-acao flex-1 cursor-pointer border border-transparent sm:min-w-28 sm:flex-none lg:min-w-0 lg:flex-1 lg:px-2 lg:text-[0.8125rem]/5">Salvar</button>
                    </div>
                  </div>
                </form>
              @else
                @foreach ($campos as $campo => $rotuloCampo)
                  <div class="min-w-0">
                    <p class="mb-1 text-[0.6875rem] font-bold text-slate-600 lg:sr-only">{{ $campo === 'registro' ? 'Registro (INPI)' : $rotuloCampo }}</p>
                    @include('publicacoes.pilula', ['valor' => $publicacao?->{$campo}, 'rotulo' => $publicacao?->rotulo($campo)])
                    @php $detalhe = $campo === 'registro' ? ($publicacao?->registro === 'registrado' ? $publicacao->registro_numero : null) : $publicacao?->{"{$campo}_motivo"}; @endphp
                    @if (filled($detalhe))
                      <p class="mt-1 text-xs leading-snug break-words text-slate-600 {{ $campo === 'registro' ? 'font-semibold tabular-nums text-slate-700' : '' }}">{{ $detalhe }}</p>
                    @endif
                  </div>
                @endforeach

                <div class="col-span-2 flex justify-end border-t border-slate-100 pt-3 lg:col-span-1 lg:border-0 lg:pt-0">
                  <button type="button" id="editar-publicacao-{{ $projeto->id }}" wire:click="editar({{ $projeto->id }})" x-on:click="voltar = {{ $projeto->id }}"
                          x-init="if (voltar === {{ $projeto->id }}) { voltar = null; $nextTick(() => $el.focus()) }"
                          aria-label="Editar publicação de {{ $projeto->nome }}"
                          class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-[0.8125rem] font-semibold text-slate-700 hover:border-primary-300 hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:w-auto">
                    <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 2.5l3 3-8 8H2.5v-3z"/></svg>
                    Editar
                  </button>
                </div>
              @endif
            </article>
          @endforeach
        </div>

        @include('partials.paginacao', ['paginador' => $projetos])
      @endif
    </section>
  </main>
  </div>

  {{-- Detalhe do projeto por cima da aba: a mesma janela do detalhe no quadro (tela toda no celular, centrada
       e em duas colunas no computador). Fecha com ✕, Esc ou clique no fundo; "Abrir no quadro" leva à página
       do projeto. --}}
  @if ($aberto)
    <div class="fixed inset-0 z-40 flex items-stretch justify-center sm:items-center sm:p-6" data-trava-rolagem wire:key="painel-publicacao-{{ $aberto->id }}"
         x-data x-init="$nextTick(() => $refs.fechar.focus({ preventScroll: true }))"
         x-on:keydown.escape.window="$wire.fecharPainel()">
      <div class="absolute inset-0 bg-slate-950/50" wire:click="fecharPainel" aria-hidden="true"></div>
      <aside id="painel-publicacao" role="dialog" aria-modal="true" aria-labelledby="painel-titulo{{ filled($aberto->nome_app) ? ' painel-nome-projeto' : '' }}"
             class="relative flex w-full flex-col overflow-y-auto overscroll-contain bg-slate-50 shadow-[0_24px_64px_rgba(15,23,43,0.25)] sm:max-h-[calc(100dvh-3rem)] sm:max-w-5xl sm:rounded-lg sm:border sm:border-slate-200">
        <div class="border-b border-slate-200 bg-white px-6 pt-5 pb-4 sm:px-7">
          <div class="flex items-start justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
              <span class="sobretitulo tabular-nums">Semestre {{ $aberto->quadro->semestre }}</span>
              @include('projetos.detalhe-selos', ['projeto' => $aberto])
            </div>
            <button type="button" x-ref="fechar" wire:click="fecharPainel" aria-label="Fechar" class="botao-icone -mt-2 -mr-2">
              <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
            </button>
          </div>

          <h2 id="painel-titulo" class="mt-1 text-xl leading-snug font-extrabold tracking-tight text-balance break-words text-slate-900 sm:text-[1.4rem]">{{ $aberto->nome_app ?: $aberto->nome }}</h2>
          @include('projetos.detalhe-resumo', ['projeto' => $aberto])
        </div>

        <div class="px-6 py-5 sm:px-7">
          <div class="grid gap-5 lg:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-5">
              @include('projetos.detalhe-principal', ['projeto' => $aberto, 'somenteLeitura' => true])
            </div>
            <div class="flex min-w-0 flex-col gap-5">
              @include('projetos.detalhe-dados', ['projeto' => $aberto])
            </div>
          </div>
        </div>

        <div class="mt-auto flex border-t border-slate-200 bg-white px-6 py-4 sm:justify-end sm:px-7">
          <a id="abrir-no-quadro" href="{{ route('projetos.show', $aberto) }}" class="botao-secundario w-full sm:w-auto">
            Abrir no quadro
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10m0 0-4-4m4 4-4 4"/></svg>
          </a>
        </div>
      </aside>
    </div>
  @endif
</div>
