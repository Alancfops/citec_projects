{{-- Visão "Etapas": uma coluna por etapa atual. O quadro tem a altura da tela e cada coluna rola por
     dentro (cabeçalho com a contagem sempre visível), então uma etapa com muitos projetos não estica a
     página. Arrastar o cartão para outra coluna move o projeto (mesma regra da trilha do projeto). --}}
<div id="kanban" class="flex h-[max(22rem,calc(100dvh-18.5rem))] snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-6 md:scroll-px-8 md:px-8 xl:grid xl:grid-cols-6 xl:grid-rows-[minmax(0,1fr)] xl:overflow-x-visible">
  @foreach ($colunas as $chave => $coluna)
    @php $final = $coluna['numero'] === null; @endphp
    <section data-coluna-kanban="{{ $chave }}" wire:key="kanban-{{ $chave }}" aria-labelledby="titulo-kanban-{{ $chave }}"
             class="flex h-full w-[17rem] min-w-0 shrink-0 snap-start flex-col rounded-xl xl:w-auto {{ $final ? 'bg-primary-50' : 'bg-zinc-100' }}">
      <header class="flex items-center justify-between gap-2 px-3 pt-3 pb-2">
        <h2 id="titulo-kanban-{{ $chave }}" class="flex items-center gap-2 text-sm font-bold text-zinc-900">
          @if ($final)
            <svg aria-hidden="true" class="size-5 text-primary" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd"/></svg>
          @else
            <span aria-hidden="true" class="inline-flex size-5 items-center justify-center rounded-full bg-primary text-[11px] font-bold text-white">{{ $coluna['numero'] }}</span>
          @endif
          {{ $coluna['rotulo'] }}
        </h2>
        <span class="contagem rounded-full bg-white px-2 py-0.5 text-xs font-bold text-zinc-600 tabular-nums">{{ $coluna['projetos']->count() }}</span>
      </header>

      <div data-lista data-destino="{{ $chave }}" tabindex="-1"
           class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto overscroll-contain px-3 pb-3"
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
          <p class="rounded-lg border border-dashed border-zinc-300 px-3 py-6 text-center text-xs text-zinc-600">Nenhum projeto nesta etapa</p>
        @endforelse
      </div>
    </section>
  @endforeach
</div>
