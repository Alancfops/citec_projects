{{-- Visão "Etapas": uma coluna por etapa atual. O quadro tem a altura dos cartões, no máximo o resto da tela (no celular,
     uma altura fixa) e cada coluna rola por dentro (cabeçalho com a contagem sempre visível), então uma etapa com muitos projetos não estica a
     página. Arrastar o cartão para outra coluna move o projeto (mesma regra da trilha do projeto); o
     "+" logo abaixo dos cartões abre o projeto novo já naquela etapa. --}}
<div id="kanban" class="flex h-[max(26rem,calc(100dvh-24rem))] md:h-auto md:min-h-60 md:flex-initial snap-x scroll-px-4 gap-3 overflow-x-auto [scrollbar-width:thin] px-4 pb-6 md:scroll-px-8 md:px-8 xl:grid xl:grid-cols-6 xl:grid-rows-[minmax(0,1fr)] xl:overflow-x-visible">
  @foreach ($colunas as $chave => $coluna)
    @php $final = $coluna['numero'] === null; @endphp
    <section data-coluna-kanban="{{ $chave }}" wire:key="kanban-{{ $chave }}" aria-labelledby="titulo-kanban-{{ $chave }}"
             class="flex h-full w-[17rem] min-w-0 shrink-0 snap-start flex-col rounded-lg bg-slate-100 xl:w-auto">
      <header class="flex items-center gap-2 px-3.5 pt-3 pb-3">
        <h2 id="titulo-kanban-{{ $chave }}" class="flex min-w-0 items-center gap-2 text-xs font-extrabold text-slate-900 2xl:text-[0.8125rem]">
          @if ($final)
            <span aria-hidden="true" class="grid size-5 shrink-0 place-items-center rounded-[5px] bg-emerald-50 text-emerald-700">
              <svg class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
            </span>
          @else
            <span aria-hidden="true" class="grid size-5 shrink-0 place-items-center rounded-[5px] border border-slate-200 bg-white text-[0.6875rem] font-semibold text-slate-600 tabular-nums">{{ $coluna['numero'] }}</span>
          @endif
          <span class="truncate">{{ $coluna['rotulo'] }}</span>
        </h2>
        <span class="contagem ml-auto text-[0.6875rem] text-slate-600 tabular-nums">{{ $coluna['projetos']->count() }}</span>
      </header>

      <div data-lista data-destino="{{ $chave }}" tabindex="-1"
           class="relative flex min-h-0 flex-1 flex-col gap-2.5 overflow-y-auto overscroll-contain [scrollbar-width:thin] px-2 pb-2"
           x-data
           x-init="window.Sortable?.create($el, {
             group: 'kanban-{{ $quadro->id }}', sort: false, animation: 150, forceFallback: true, fallbackTolerance: 6,
             draggable: '[data-projeto-id]', ghostClass: 'opacity-40',
             onAdd: (evento) => {
               evento.from.insertBefore(evento.item, evento.from.children[evento.oldIndex] ?? null);
               $wire.moverProjeto(Number(evento.item.dataset.projetoId), '{{ $chave }}');
             },
             {{-- O soltar gera um clique no cartão: ignora esse, senão o painel abriria. --}}
             onEnd: () => {
               const engolir = (e) => { e.preventDefault(); e.stopImmediatePropagation(); };
               document.addEventListener('click', engolir, { capture: true, once: true });
               setTimeout(() => document.removeEventListener('click', engolir, { capture: true }), 50);
             },
           })">
        @forelse ($coluna['projetos'] as $projeto)
          @include('projetos.cartao', ['projeto' => $projeto, 'quadro' => $quadro, 'filtros' => $filtros])
        @empty
          <p class="flex min-h-22 items-center justify-center rounded-md border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-600">
            Nenhum projeto nesta etapa
          </p>
        @endforelse

        {{-- Logo abaixo do último cartão (fora do que se arrasta: o Sortable só pega [data-projeto-id]). --}}
        @unless ($final)
          <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo', 'etapa' => $chave]) }}" wire:click.prevent="novo('{{ $chave }}')"
             data-novo-na-etapa="{{ $chave }}" title="Novo projeto em {{ $coluna['rotulo'] }}"
             class="mx-auto mt-1 grid size-9 shrink-0 place-items-center rounded-md text-slate-500 hover:bg-white hover:text-primary focus-visible:outline-2 focus-visible:outline-primary">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
            <span class="sr-only">Novo projeto em {{ $coluna['rotulo'] }}</span>
          </a>
        @endunless
      </div>

    </section>
  @endforeach
</div>

