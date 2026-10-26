{{-- Menu Exportar (quadro e registro): antes dos formatos, diz o que vai sair. A exportação segue a
     busca e os filtros da tela (serve de levantamento); com filtro, oferece também o semestre inteiro.
     Recebe: $rota, $parametros (quadro + filtros da tela), $exportaveis, $total, $quadro, $descricao
     ("" = sem filtro) e, opcional, $alinhar = 'direita' quando o botão fica na borda direita da tela
     (o painel abre para a esquerda e não estoura no celular). Menu nativo (<details>), funciona sem JS. --}}
@php
  $filtrado = $descricao !== '';
  $lado = ($alinhar ?? 'esquerda') === 'direita' ? 'right-0' : 'left-0 sm:right-0 sm:left-auto';
  $formatos = ['xlsx' => 'Planilha do Excel (.xlsx)', 'csv' => 'CSV (.csv)', 'pdf' => 'PDF para imprimir (.pdf)'];
  $item = 'flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-slate-700 hover:bg-primary-50 hover:text-primary-700 focus-visible:bg-primary-50 focus-visible:outline-none';
@endphp
<details class="group relative" x-data x-on:click.outside="$el.removeAttribute('open')">
  <summary class="botao-secundario h-9 w-full cursor-pointer list-none px-3 py-0 [&::-webkit-details-marker]:hidden">
    <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
    Exportar
  </summary>
  <div class="absolute {{ $lado }} z-30 mt-2 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-[0_8px_24px_rgba(15,23,43,0.12)]">
    <p data-aviso-exportacao class="px-3 pt-2 pb-2 text-xs leading-relaxed text-slate-600">
      @if ($filtrado)
        Vai exportar <strong class="text-slate-900">{{ $exportaveis }} de {{ $total === 1 ? '1 projeto' : "{$total} projetos" }}</strong> de {{ $quadro }}, filtrados por {{ $descricao }}.
      @else
        Vai exportar <strong class="text-slate-900">{{ $total === 1 ? 'o 1 projeto' : "os {$total} projetos" }}</strong> de {{ $quadro }}.
      @endif
    </p>
    @foreach ($formatos as $formato => $rotulo)
      <a href="{{ route($rota, [...$parametros, 'formato' => $formato]) }}" class="{{ $item }}">{{ $rotulo }}</a>
    @endforeach

    @if ($filtrado)
      <details data-exportar-inteiro class="border-t border-slate-100">
        <summary class="cursor-pointer list-none px-3 py-2 text-xs font-semibold text-primary-700 hover:bg-primary-50 [&::-webkit-details-marker]:hidden">Exportar o semestre inteiro ({{ $total === 1 ? '1 projeto' : "{$total} projetos" }})</summary>
        @foreach ($formatos as $formato => $rotulo)
          <a href="{{ route($rota, ['quadro' => $parametros['quadro'], 'formato' => $formato]) }}" class="{{ $item }} pl-6">{{ $rotulo }}</a>
        @endforeach
      </details>
    @endif
  </div>
</details>
