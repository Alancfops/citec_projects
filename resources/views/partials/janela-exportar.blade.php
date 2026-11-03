{{-- Janela "Exportar projetos" (quadro e registro; aberta pelo botão do cabeçalho ou pelo menu ⋯ do
     celular, com o estado `exportar` do x-data da página). Antes de baixar, diz o que vai sair: a
     exportação segue a busca e os filtros da tela (serve de levantamento) e, com filtro, deixa
     escolher o semestre inteiro. Recebe: $rota, $parametros (quadro + filtros da tela), $exportaveis,
     $total, $quadro, $descricao ("" = sem filtro). Sem JS, "Baixar arquivo" baixa o Excel filtrado. --}}
@php
  $filtrado = $descricao !== '';
  $contagem = fn (int $n) => $n === 1 ? '1 projeto' : "{$n} projetos";
  $formatos = [
      'xlsx' => ['Planilha do Excel', '.xlsx', 'M4 3.5h8l3 3V16a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 4 16V4a.5.5 0 0 1 .5-.5ZM7 9.5h6M7 12h6M7 14.5h4'],
      'csv' => ['CSV', '.csv', 'M4 3.5h8l3 3V16a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 4 16V4a.5.5 0 0 1 .5-.5ZM7 10h6M7 13h6'],
      'pdf' => ['PDF para impressão', '.pdf', 'M4 3.5h8l3 3V16a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 4 16V4a.5.5 0 0 1 .5-.5ZM7 10h6M7 12.5h6M7 15h3'],
  ];
  $endereco = fn (string $formato, bool $comFiltros) => route($rota, [...($comFiltros ? $parametros : ['quadro' => $parametros['quadro']]), 'formato' => $formato]);
  $opcao = 'relative flex cursor-pointer items-center gap-3 rounded-md border border-slate-200 px-3.5 py-3 text-slate-700 hover:border-primary-300 has-checked:border-primary has-checked:bg-primary-50 has-checked:text-primary-700 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary';
@endphp
<div x-show="exportar" x-cloak x-bind:data-trava-rolagem="exportar" x-on:keydown.escape.window="exportar = false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
  <div class="absolute inset-0 bg-slate-950/50" x-on:click="exportar = false" aria-hidden="true"></div>
  <div id="janela-exportar" role="dialog" aria-modal="true" aria-labelledby="janela-exportar-titulo" x-data="{ escopo: 'filtrado', formato: 'xlsx' }"
       class="relative flex max-h-[calc(100dvh-2rem)] w-full max-w-[30rem] flex-col overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-[0_24px_64px_rgba(15,23,43,0.25)]">
    <div class="px-6 pt-6 sm:px-7">
      <div class="flex items-start justify-between gap-4">
        <div>
          <span class="sobretitulo">Arquivos</span>
          <h2 id="janela-exportar-titulo" class="mt-1 text-xl font-extrabold text-slate-900">Exportar projetos</h2>
        </div>
        <button type="button" x-on:click="exportar = false" aria-label="Fechar" class="botao-icone -mt-1 -mr-2">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
        </button>
      </div>
      <p data-aviso-exportacao class="mt-1 text-[0.8125rem] leading-relaxed text-slate-600">
        @if ($filtrado)
          Vai exportar <strong class="text-slate-900">{{ $exportaveis }} de {{ $contagem($total) }}</strong> de {{ $quadro }}, filtrados por {{ $descricao }}.
        @else
          Vai exportar <strong class="text-slate-900">{{ $total === 1 ? 'o 1 projeto' : "os {$total} projetos" }}</strong> de {{ $quadro }}.
        @endif
      </p>
    </div>

    <div class="space-y-5 px-6 py-5 sm:px-7">
      @if ($filtrado)
        <fieldset>
          <legend class="mb-2 text-sm font-semibold text-slate-900">O que exportar</legend>
          <div class="grid gap-2 sm:grid-cols-2">
            @foreach (['filtrado' => ['Só os filtrados', $contagem($exportaveis)], 'inteiro' => ['Semestre inteiro', $contagem($total)]] as $valor => [$rotulo, $quantos])
              <label class="{{ $opcao }}">
                <input type="radio" name="escopo" value="{{ $valor }}" x-model="escopo" @checked($valor === 'filtrado') class="sr-only">
                <span><span class="block text-sm font-semibold">{{ $rotulo }}</span><span class="text-xs text-slate-500">{{ $quantos }}</span></span>
              </label>
            @endforeach
          </div>
        </fieldset>
      @endif

      <fieldset>
        <legend class="mb-2 text-sm font-semibold text-slate-900">Formato do arquivo</legend>
        <div class="space-y-2">
          @foreach ($formatos as $formato => [$rotulo, $extensao, $icone])
            <label class="{{ $opcao }}">
              <input type="radio" name="formato" value="{{ $formato }}" x-model="formato" x-ref="formato_{{ $formato }}" @checked($formato === 'xlsx') class="sr-only"
                     data-filtrado="{{ $endereco($formato, true) }}" data-inteiro="{{ $endereco($formato, false) }}">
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
      <a id="baixar-exportacao" href="{{ $endereco('xlsx', true) }}" x-bind:href="$refs['formato_' + formato].dataset[escopo]"
         x-on:click="setTimeout(() => exportar = false)" class="botao-acao flex-1">
        <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
        Baixar arquivo
      </a>
    </div>
  </div>
</div>
