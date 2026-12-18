{{-- Visão "Etapas": uma coluna por etapa atual. No celular as colunas deslizam de lado (o dedo em cima de um cartão
     também: a lista só segura a rolagem vertical) e as pílulas acima levam a cada etapa. O quadro tem a altura dos cartões, no máximo o resto da tela (no celular,
     uma altura fixa) e cada coluna rola por dentro (cabeçalho com a contagem sempre visível), então uma etapa com muitos projetos não estica a
     página. Arrastar o cartão para outra coluna move o projeto (mesma regra da trilha do projeto); o
     "+" logo abaixo dos cartões abre o projeto novo já naquela etapa. Clicar no nome da etapa a expande (drill-down). --}}
@php
  // Drill-down: com uma etapa expandida (?coluna=), só ela, ocupando o quadro em grade e com os cartões completos.
  $expandida = $this->coluna;
  $url = fn (string $chave) => route('quadros.show', ['quadro' => $quadro, ...collect($filtros)->except('coluna')->all(), ...($chave !== '' ? ['coluna' => $chave] : [])]);
@endphp
@unless ($expandida)
  @include('partials.etapas-kanban-celular', ['colunas' => $colunas])
@endunless
<div id="kanban" class="{{ $expandida ? 'px-4 pb-6 md:px-8' : 'flex h-[max(26rem,calc(100dvh-24rem))] md:h-auto md:min-h-60 md:flex-initial snap-x scroll-px-4 gap-3 overflow-x-auto [scrollbar-width:thin] px-4 pb-6 md:scroll-px-8 md:px-8 xl:grid xl:grid-cols-[repeat(var(--colunas-kanban),minmax(0,1fr))] xl:grid-rows-[minmax(0,1fr)] xl:overflow-x-visible' }}"
     @unless ($expandida) style="--colunas-kanban: {{ count($colunas) }}" @endunless>
  @if ($expandida)
    @include('partials.abas-coluna', ['colunas' => $colunas, 'expandida' => $expandida, 'url' => $url])
  @endif
  @foreach ($expandida ? [$expandida => $colunas[$expandida]] : $colunas as $chave => $coluna)
    @php $final = $coluna['numero'] === null; @endphp
    <section id="coluna-kanban-{{ $chave }}" data-coluna-kanban="{{ $chave }}" wire:key="kanban-{{ $chave }}" aria-labelledby="titulo-kanban-{{ $chave }}"
             class="flex min-w-0 flex-col rounded-lg border border-slate-200 bg-slate-100 dark:border-transparent {{ $expandida ? '' : 'h-full w-[17rem] shrink-0 snap-start xl:w-auto' }}">
      @include('partials.cabecalho-coluna', ['idTitulo' => "titulo-kanban-{$chave}", 'href' => $url($chave)])

      <div data-lista data-destino="{{ $chave }}" tabindex="-1"
           class="relative gap-2.5 px-2 pb-2 {{ $expandida ? 'grid items-start sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4' : 'flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-y-contain [scrollbar-width:thin]' }}"
           x-data
           @can('mudar_etapas')
           {{-- Segurar o cartão no celular abriria o menu do link (ou a seleção de texto) em vez de pegá-lo. --}}
           x-on:contextmenu="$event.target.closest('[data-projeto-id]') && matchMedia('(pointer: coarse)').matches && $event.preventDefault()"
           x-init="window.Sortable?.create($el, {
             group: 'kanban-{{ $quadro->id }}', sort: false, animation: 150, forceFallback: true, fallbackTolerance: 6,
             {{-- No toque, só pressionar e segurar pega o cartão: deslizar o dedo antes disso rola o quadro. Mouse, como antes. --}}
             delay: 300, delayOnTouchOnly: true, touchStartThreshold: 8,
             onChoose: (evento) => { if (evento.originalEvent?.pointerType === 'touch' || evento.originalEvent?.touches) navigator.vibrate?.(12); },
             draggable: '[data-projeto-id]', ghostClass: 'opacity-40',
             onAdd: (evento) => {
               evento.from.insertBefore(evento.item, evento.from.children[evento.oldIndex] ?? null);
               @if ($chave === 'concluido')
                 {{-- Pede confirmação: o botão escondido abaixo leva o projeto e a mensagem; cancelar deixa o cartão onde estava. --}}
                 const botao = document.getElementById('confirmar-conclusao'), nome = evento.item.querySelector('h3').textContent.trim();
                 botao.dataset.projeto = evento.item.dataset.projetoId;
                 botao.dataset.confirmar = `Todas as etapas de “${nome}” ficam concluídas e o projeto vai para Concluídos.`;
                 botao.click();
               @else
                 $wire.moverProjeto(Number(evento.item.dataset.projetoId), '{{ $chave }}');
               @endif
             },
             {{-- O soltar gera um clique no cartão: ignora esse, senão o painel abriria. --}}
             onEnd: () => {
               const engolir = (e) => { e.preventDefault(); e.stopImmediatePropagation(); };
               document.addEventListener('click', engolir, { capture: true, once: true });
               setTimeout(() => document.removeEventListener('click', engolir, { capture: true }), 50);
             },
           })"
           @endcan>
        @forelse ($coluna['projetos'] as $projeto)
          @include('projetos.cartao', ['projeto' => $projeto, 'quadro' => $quadro, 'filtros' => $filtros, 'completo' => (bool) $expandida])
        @empty
          <p class="flex min-h-22 items-center justify-center rounded-md border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-600">
            Nenhum projeto nesta etapa
          </p>
        @endforelse

        {{-- Logo abaixo do último cartão (fora do que se arrasta: o Sortable só pega [data-projeto-id]). --}}
        @if (! $final && Gate::allows('editar_projetos'))
          <a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'painel' => 'novo', 'etapa' => $chave]) }}" wire:click.prevent="novo('{{ $chave }}')"
             data-novo-na-etapa="{{ $chave }}" title="Novo projeto em {{ $coluna['rotulo'] }}"
             class="mx-auto mt-1 grid size-9 shrink-0 place-items-center rounded-md text-slate-500 hover:bg-white hover:text-primary focus-visible:outline-2 focus-visible:outline-primary">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
            <span class="sr-only">Novo projeto em {{ $coluna['rotulo'] }}</span>
          </a>
        @endif
      </div>

    </section>
  @endforeach

  {{-- Soltar em "Concluídos": a janela de confirmação segura o clique do onAdd neste botão e, confirmado, ele move. --}}
@can('mudar_etapas')
  <button type="button" id="confirmar-conclusao" hidden data-confirmar="" data-confirmar-titulo="Concluir projeto?" data-confirmar-botao="Concluir projeto"
          x-data x-on:click="$wire.moverProjeto(Number($el.dataset.projeto), 'concluido')"></button>
@endcan
</div>

