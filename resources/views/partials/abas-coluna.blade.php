{{-- Etapa expandida (drill-down): o voltar para o quadro inteiro e uma aba por etapa, com a contagem,
     para trocar sem voltar. $url monta o link de cada etapa ("" = todas). --}}
<nav aria-label="Etapas" class="mb-3 flex flex-wrap items-center gap-2">
  <a href="{{ $url('') }}" id="voltar-quadro" wire:click.prevent="expandirColuna('')"
     class="botao-secundario h-8 shrink-0 px-2.5 py-0 text-[0.8125rem]">
    <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3.5 5.5 8l4.5 4.5"/></svg>
    Todas as etapas
  </a>
  <div class="flex min-w-0 flex-1 gap-1 overflow-x-auto [scrollbar-width:thin]">
    @foreach ($colunas as $chave => $aba)
      @php $atual = $chave === $expandida; @endphp
      <a href="{{ $url($chave) }}" wire:click.prevent="expandirColuna('{{ $chave }}')" data-aba-coluna="{{ $chave }}" wire:key="aba-{{ $chave }}"
         @if ($atual) aria-current="true" @endif
         class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded px-2.5 text-[0.8125rem] font-semibold focus-visible:outline-2 focus-visible:outline-primary {{ $atual ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100' }}">
        {{ $aba['rotulo'] }}
        <span class="text-[0.6875rem] font-normal tabular-nums {{ $atual ? '' : 'text-slate-600' }}">{{ $aba['projetos']->count() }}</span>
      </a>
    @endforeach
  </div>
</nav>
