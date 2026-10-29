{{-- Cabeçalho de uma coluna dos kanbans (desenvolvimento e registro): número (ou ✓ na última), nome e contagem.
     O nome é o link que expande a etapa (drill-down); expandida, vira só o título. --}}
<header class="flex items-center gap-2 px-3.5 pt-3 pb-3">
  <h2 id="{{ $idTitulo }}" class="flex min-w-0 items-center gap-2 text-xs font-extrabold text-slate-900 2xl:text-[0.8125rem]">
    @if ($final)
      <span aria-hidden="true" class="grid size-5 shrink-0 place-items-center rounded-[5px] bg-emerald-50 text-emerald-700">
        <svg class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
      </span>
    @else
      <span aria-hidden="true" class="grid size-5 shrink-0 place-items-center rounded-[5px] border border-slate-200 bg-white text-[0.6875rem] font-semibold text-slate-600 tabular-nums">{{ $coluna['numero'] }}</span>
    @endif
    @if ($expandida)
      <span class="truncate">{{ $coluna['rotulo'] }}</span>
    @else
      <a href="{{ $href }}" wire:click.prevent="expandirColuna('{{ $chave }}')" data-expandir-coluna="{{ $chave }}" title="Ver todos os projetos em {{ $coluna['rotulo'] }}"
         class="group/expandir flex min-w-0 items-center gap-1 rounded hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        <span class="truncate">{{ $coluna['rotulo'] }}</span>
        <svg aria-hidden="true" class="size-3.5 shrink-0 text-slate-500 group-hover/expandir:text-primary" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 2.5h4v4M6.5 13.5h-4v-4M13.5 2.5 9 7M2.5 13.5 7 9"/></svg>
      </a>
    @endif
  </h2>
  <span class="contagem ml-auto text-[0.6875rem] text-slate-600 tabular-nums">{{ $coluna['projetos']->count() }}</span>
</header>
