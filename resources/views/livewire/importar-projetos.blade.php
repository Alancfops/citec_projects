@php
  $plural = fn (int $n, string $um, string $varios) => $n === 1 ? "1 {$um}" : "{$n} {$varios}";
@endphp
<div class="flex flex-col gap-6">
  @if ($etapa === 'escolher')
    <section class="flex flex-col gap-4">
      {{-- Semestre de destino: lista de seleção do sistema (partials/seletor-lista). O $set dispara o
           updatedSemestre, que reanalisa o arquivo já enviado quando o erro era o semestre. --}}
      @php $erroSemestre = $errors->first('semestre'); @endphp
      <div class="space-y-1.5">
        <label for="importar-semestre" class="rotulo-campo {{ $erroSemestre ? 'text-red-600' : '' }}">Semestre</label>
        @include('partials.seletor-lista', [
          'id' => 'importar-semestre', 'rotulo' => 'Semestre',
          'opcoes' => $semestres->mapWithKeys(fn ($opcao) => [$opcao->id => $opcao.($opcao->ehVigente() ? ' (vigente)' : '')])->all(),
          'atual' => $destino?->id ?? '',
          'vazio' => 'Escolha o semestre…',
          'acao' => fn ($valor) => "\$set('semestre', '{$valor}')",
          'erro' => (bool) $erroSemestre, 'descricao' => $erroSemestre ? 'semestre_ajuda' : null,
          'classe' => 'campo font-semibold '.($erroSemestre ? 'campo-com-erro' : ''),
        ])
        @if ($erroSemestre)
          <p id="semestre_ajuda" class="text-sm font-medium text-red-600">{{ $erroSemestre }}</p>
        @endif
      </div>

      <label for="arquivo"
             class="relative flex cursor-pointer flex-col items-center gap-2 rounded-lg border-2 border-dashed px-6 py-10 text-center hover:border-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary {{ $errors->has('arquivo') ? 'border-red-600 bg-red-50' : 'border-primary-200 bg-white' }}">
        <svg aria-hidden="true" class="size-8 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M12 18v-6m0 0-2.5 2.5M12 12l2.5 2.5"/></svg>
        <span class="text-sm font-semibold text-primary">Escolher arquivo</span>
        <span class="text-xs text-slate-500">.xlsx ou .csv, até 5 MB</span>
        <input type="file" id="arquivo" wire:model="arquivo" accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
               class="sr-only" @if ($errors->has('arquivo')) aria-invalid="true" aria-describedby="arquivo_ajuda" @endif>
      </label>
      <p wire:loading wire:target="arquivo" class="text-sm text-slate-600" role="status">Lendo a planilha…</p>
      @error('arquivo')
        <p id="arquivo_ajuda" class="text-sm font-medium text-red-600">{{ $message }}</p>
      @enderror

      {{-- Aberto de início: quem monta a planilha precisa ver quais colunas o sistema lê. --}}
      <details class="group border-y border-slate-200" open>
        <summary class="flex cursor-pointer list-none items-center justify-between py-3.5 text-sm font-semibold text-slate-900 [&::-webkit-details-marker]:hidden">
          O que a planilha precisa ter
          <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="12" height="12" class="transition-transform group-open:rotate-180">
        </summary>
        <div class="space-y-3 pb-4 text-[0.8125rem] leading-relaxed text-slate-600">
          <p>Excel (.xlsx) ou CSV com um projeto por linha e os nomes das colunas na primeira linha, em qualquer ordem. Só <strong class="text-slate-800">Projeto</strong> é obrigatória; as outras colunas são lidas se existirem, e as que o sistema não conhece são ignoradas.</p>
          <table id="guia-colunas" class="w-full border-collapse text-left text-[0.8125rem]">
            <caption class="sr-only">Colunas que o sistema lê na planilha</caption>
            <thead class="max-sm:sr-only">
              <tr class="border-b border-slate-200 text-xs text-slate-500">
                <th scope="col" class="py-1.5 pr-3 font-semibold">Coluna</th>
                <th scope="col" class="py-1.5 font-semibold">O que escrever</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              @foreach (\App\Planilhas\ColunasProjeto::guia(Gate::allows('editar_projetos')) as $coluna)
                <tr class="max-sm:block max-sm:py-2" wire:key="guia-{{ $loop->index }}">
                  <th scope="row" class="py-2 pr-3 align-top font-normal max-sm:block max-sm:py-0 sm:w-2/5">
                    <span class="font-semibold text-slate-900">{{ $coluna['coluna'] }}</span>
                    @if ($coluna['obrigatoria'])
                      <span class="ml-1 rounded bg-primary-100 px-1.5 py-0.5 text-[0.6875rem] font-bold text-primary-700">obrigatória</span>
                    @endif
                    @if ($coluna['tambem'])
                      <span class="block text-xs text-slate-500">também: {{ $coluna['tambem'] }}</span>
                    @endif
                  </th>
                  <td class="py-2 align-top max-sm:block max-sm:py-0">{{ $coluna['valores'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
          <p>Maiúsculas e acentos no nome da coluna não importam. Projeto que já existe no semestre ganha os alunos que faltam e os campos que estão vazios nele; o que já está preenchido não muda. Nada é gravado antes de você conferir a prévia.</p>
          <p>
            Não tem a planilha pronta? Baixe o modelo:
            <a href="{{ route('importacao.modelo', 'xlsx') }}" class="font-semibold text-primary underline">Excel</a> ou
            <a href="{{ route('importacao.modelo', 'csv') }}" class="font-semibold text-primary underline">CSV</a>.
          </p>
        </div>
      </details>

      <button type="button" wire:click="$parent.fecharPainel()" class="botao-secundario w-full cursor-pointer">Cancelar</button>
    </section>

  @elseif ($etapa === 'previa')
    <section class="flex flex-col gap-4" aria-labelledby="previa-titulo">
      <div>
        <h3 id="previa-titulo" class="text-lg font-bold text-slate-900">Confira antes de importar</h3>
        <p class="text-sm text-slate-600">{{ $nomeArquivo }}</p>
        @if ($destino)
          <p id="previa-destino" class="mt-2 text-sm text-slate-700">Os projetos entram no semestre <strong class="font-semibold text-slate-900 tabular-nums">{{ $destino }}</strong>.</p>
        @endif
      </div>

      @foreach ($errosGerais as $erro)
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $erro }}</p>
      @endforeach

      @if ($errosGerais === [])
        {{-- Celular: 2 colunas, a última (erros) ocupa a linha toda. A partir de sm: o que entra/existe em cima (3), o que fica de fora embaixo (2). --}}
        <ul class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200 sm:grid-cols-6">
          <li class="bg-white p-3 sm:col-span-2"><span class="block text-2xl font-extrabold text-primary tabular-nums">{{ count($novos) }}</span><span class="text-sm text-slate-600">{{ count($novos) === 1 ? 'projeto novo' : 'projetos novos' }}</span></li>
          <li class="bg-white p-3 sm:col-span-2"><span class="block text-2xl font-extrabold text-primary tabular-nums">{{ count($atualizados) }}</span><span class="text-sm text-slate-600">{{ count($atualizados) === 1 ? 'completado' : 'completados' }}</span></li>
          <li class="bg-white p-3 sm:col-span-2"><span class="block text-2xl font-extrabold text-slate-700 tabular-nums">{{ count($existentes) }}</span><span class="text-sm text-slate-600">{{ count($existentes) === 1 ? 'já existe no semestre' : 'já existem no semestre' }}</span></li>
          <li id="resumo-faltando" class="bg-white p-3 sm:col-span-3"><span class="block text-2xl font-extrabold tabular-nums {{ $faltando ? 'text-accent-800' : 'text-slate-700' }}">{{ count($faltando) }}</span><span class="text-sm text-slate-600">{{ count($faltando) === 1 ? 'linha faltando dados' : 'linhas faltando dados' }}</span></li>
          <li class="col-span-2 bg-white p-3 sm:col-span-3"><span class="block text-2xl font-extrabold tabular-nums {{ $erros ? 'text-red-600' : 'text-slate-700' }}">{{ count($erros) }}</span><span class="text-sm text-slate-600">{{ count($erros) === 1 ? 'linha com erro' : 'linhas com erro' }}</span></li>
        </ul>
        <p class="sr-only">{{ $plural(count($novos), 'projeto novo', 'projetos novos') }}, {{ $plural(count($atualizados), 'completado', 'completados') }}, {{ count($existentes) === 1 ? '1 já existe no semestre' : count($existentes).' já existem no semestre' }}, {{ $plural(count($faltando), 'linha faltando dados', 'linhas faltando dados') }}, {{ $plural(count($erros), 'linha com erro', 'linhas com erro') }}.</p>

        @if ($colunasLidas)
          <div id="colunas-lidas" class="text-sm text-slate-600">
            <p class="font-semibold text-slate-900">Colunas que o sistema vai ler</p>
            <ul class="mt-1 flex flex-wrap gap-1.5">
              @foreach ($colunasLidas as $coluna)
                <li class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5" wire:key="lida-{{ $loop->index }}">
                  {{ $coluna['titulo'] }}@if (\App\Planilhas\ColunasProjeto::normalizar($coluna['titulo']) !== \App\Planilhas\ColunasProjeto::normalizar($coluna['campo']))
                    <span aria-hidden="true">→</span><span class="sr-only">vai para</span> <strong class="font-semibold text-slate-800">{{ $coluna['campo'] }}</strong>@endif
                </li>
              @endforeach
            </ul>
          </div>
        @endif

        @if ($colunasIgnoradas)
          <p class="text-sm text-slate-600">Colunas ignoradas (não existem no sistema): {{ implode(', ', $colunasIgnoradas) }}.</p>
        @endif

        @if ($novos)
          <details class="rounded-lg border border-slate-200 bg-white" open>
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-900">Vão entrar ({{ count($novos) }})</summary>
            <ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto border-t border-slate-100 text-sm">
              @foreach ($novos as $novo)
                <li class="flex justify-between gap-3 px-4 py-2" wire:key="novo-{{ $novo['linha'] }}">
                  <span class="min-w-0 truncate text-slate-900">{{ $novo['atributos']['nome'] }}</span>
                  <span class="shrink-0 text-xs text-slate-500">{{ count($novo['linhas']) === 1 ? 'linha' : 'linhas' }} {{ implode(', ', $novo['linhas']) }}</span>
                </li>
              @endforeach
            </ul>
          </details>
        @endif

        @if ($atualizados)
          <details id="previa-completados" class="rounded-lg border border-slate-200 bg-white" open>
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-900">Vão ser completados ({{ count($atualizados) }})</summary>
            <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto border-t border-slate-100 text-sm">
              @foreach ($atualizados as $atualizado)
                @php
                  // O que entra no projeto: alunos e matrículas novos e os campos que estavam vazios.
                  $entra = array_merge(
                    $atualizado['devs'] ? [['rotulo' => 'Alunos', 'valor' => implode(', ', $atualizado['devs'])]] : [],
                    ($atualizado['logins'] ?? []) ? [['rotulo' => 'Matrículas', 'valor' => implode(', ', $atualizado['logins'])]] : [],
                    $atualizado['preenchidos'] ?? [],
                  );
                @endphp
                <li class="px-4 py-2.5" wire:key="atualizado-{{ $atualizado['id'] }}">
                  <div class="flex justify-between gap-3">
                    <span class="min-w-0 truncate font-semibold text-slate-900">{{ $atualizado['nome'] }}</span>
                    <span class="shrink-0 text-xs text-slate-500">{{ count($atualizado['linhas']) === 1 ? 'linha' : 'linhas' }} {{ implode(', ', $atualizado['linhas']) }}</span>
                  </div>
                  @if ($entra)
                    <ul class="mt-1 space-y-0.5 text-[0.8125rem]" aria-label="O que entra em {{ $atualizado['nome'] }}">
                      @foreach ($entra as $item)
                        <li class="break-words" wire:key="atualizado-{{ $atualizado['id'] }}-{{ $loop->index }}"><span class="text-slate-600">{{ $item['rotulo'] }}:</span> <span class="font-semibold text-primary-700">{{ $item['valor'] }}</span></li>
                      @endforeach
                    </ul>
                  @endif
                </li>
              @endforeach
            </ul>
          </details>
        @endif

        @if ($faltando)
          <details id="previa-faltando" class="rounded-lg border border-accent-200 bg-white" open>
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-accent-800">Ainda faltando dados ({{ count($faltando) }})</summary>
            <p class="border-t border-accent-200 bg-accent-50 px-4 py-2 text-[0.8125rem] text-slate-700">Não entram agora. Preencha na planilha e importe de novo.</p>
            <ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto border-t border-accent-200 text-sm">
              @foreach ($faltando as $item)
                <li class="break-words px-4 py-2" wire:key="faltando-{{ $item['linha'] }}">
                  <span class="font-semibold text-slate-900">Linha {{ $item['linha'] }}</span>@if ($item['quem'] !== null && $item['quem'] !== '')<span class="text-slate-900"> · {{ $item['quem'] }}</span>@endif <span class="text-slate-700">— falta: <span class="font-semibold text-accent-800">{{ implode(', ', $item['faltam']) }}</span></span>
                </li>
              @endforeach
            </ul>
          </details>
        @endif

        @if ($erros)
          <details class="rounded-lg border border-red-200 bg-white" open>
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-red-700">Ficam de fora por erro ({{ count($erros) }})</summary>
            <ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto border-t border-red-100 text-sm">
              @foreach ($erros as $erro)
                <li class="px-4 py-2" wire:key="erro-{{ $erro['linha'] }}">
                  <span class="font-semibold text-slate-900">Linha {{ $erro['linha'] }}:</span>
                  <span class="text-slate-700">{{ implode('; ', $erro['mensagens']) }}</span>
                </li>
              @endforeach
            </ul>
          </details>
        @endif

        @if ($existentes)
          <details class="rounded-lg border border-slate-200 bg-white">
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-700">Já existem no semestre ({{ count($existentes) }})</summary>
            <ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto border-t border-slate-100 text-sm">
              @foreach ($existentes as $existente)
                <li class="flex justify-between gap-3 px-4 py-2" wire:key="existente-{{ $existente['linha'] }}">
                  <span class="min-w-0 truncate text-slate-700">{{ $existente['nome'] }}</span>
                  <span class="shrink-0 text-xs text-slate-500">linha {{ $existente['linha'] }}</span>
                </li>
              @endforeach
            </ul>
          </details>
        @endif
      @endif

      <div class="flex flex-col gap-2 sm:flex-row">
        @if ($novos || $atualizados)
          <button type="button" wire:click="importar" wire:loading.attr="disabled" class="botao-acao flex-1 cursor-pointer py-2.5">
            @if ($novos && $atualizados)
              Importar {{ $plural(count($novos), 'projeto', 'projetos') }} e completar {{ count($atualizados) }}
            @elseif ($novos)
              Importar {{ $plural(count($novos), 'projeto', 'projetos') }}
            @else
              Completar {{ $plural(count($atualizados), 'projeto', 'projetos') }}
            @endif
          </button>
        @else
          <p class="flex-1 self-center text-sm font-medium text-slate-700">Nenhum projeto novo nem aluno novo para importar.</p>
        @endif
        <button type="button" wire:click="recomecar" class="botao-secundario cursor-pointer">Escolher outro arquivo</button>
      </div>
    </section>

  @else
    <section class="flex flex-col items-start gap-4" role="status">
      @php $outroSemestre = $destino && ! $destino->is($quadro); @endphp
      <p class="rounded-md bg-primary-100 px-4 py-3 text-sm font-semibold text-primary-700">
        {{ $plural($importados, 'projeto importado', 'projetos importados') }}{{ $destino ? " para {$destino}" : '' }}{{ $alterados ? '; '.$plural($alterados, 'projeto completado', 'projetos completados') : '' }}.
      </p>
      {{-- Em outro semestre, a ação principal é abrir aquele quadro; o aberto não muda sozinho. --}}
      <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
        @if ($outroSemestre)
          <a href="{{ route('quadros.show', $destino) }}" id="abrir-semestre-destino" class="botao-acao">Abrir semestre {{ $destino }}</a>
          <button type="button" wire:click="$parent.fecharPainel()" class="botao-secundario cursor-pointer">Fechar</button>
        @else
          <button type="button" wire:click="$parent.fecharPainel()" class="botao-acao cursor-pointer">Ver no quadro</button>
        @endif
        <button type="button" wire:click="recomecar" class="botao-secundario cursor-pointer">Importar outra planilha</button>
      </div>
    </section>
  @endif
</div>
