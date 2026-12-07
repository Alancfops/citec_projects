{{-- Registro em colunas, uma por etapa do registro (a última, "Registrado", com o ✓). Mesma moldura do
     kanban de desenvolvimento: altura limitada à tela e cada coluna rola por dentro. Arrastar o cartão
     para outra coluna muda a etapa do registro. Clicar no nome da etapa a expande (drill-down). --}}
@php
  // Drill-down: com uma etapa expandida (?coluna=), só ela, ocupando o quadro em grade e com os cartões completos.
  $expandida = $this->coluna;
  $url = fn (string $chave) => route('quadros.registro', ['quadro' => $quadro, ...collect($filtros)->except('coluna')->all(), ...($chave !== '' ? ['coluna' => $chave] : [])]);
@endphp
<div id="kanban-registro" class="{{ $expandida ? 'px-4 pb-6 md:px-8' : 'flex h-[max(26rem,calc(100dvh-24rem))] md:h-auto md:min-h-60 md:flex-initial snap-x scroll-px-4 gap-3 overflow-x-auto [scrollbar-width:thin] px-4 pb-6 md:scroll-px-8 md:px-8 xl:grid xl:grid-cols-5 xl:grid-rows-[minmax(0,1fr)] xl:overflow-x-visible' }}">
  @if ($expandida)
    @include('partials.abas-coluna', ['colunas' => $colunas, 'expandida' => $expandida, 'url' => $url])
  @endif
  @foreach ($expandida ? [$expandida => $colunas[$expandida]] : $colunas as $chave => $coluna)
    @php $final = $chave === array_key_last($colunas); @endphp
    <section data-coluna-registro="{{ $chave }}" wire:key="registro-{{ $chave }}" aria-labelledby="titulo-registro-{{ $chave }}"
             class="flex min-w-0 flex-col rounded-lg bg-slate-100 {{ $expandida ? '' : 'h-full w-[17rem] shrink-0 snap-start xl:w-auto' }}">
      @include('partials.cabecalho-coluna', ['idTitulo' => "titulo-registro-{$chave}", 'href' => $url($chave)])

      <div data-lista data-destino="{{ $chave }}" tabindex="-1"
           class="relative gap-2.5 px-2 pb-2 {{ $expandida ? 'grid items-start sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4' : 'flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain [scrollbar-width:thin]' }}"
           x-data
           @can('mudar_etapas_registro')
           x-init="window.Sortable?.create($el, {
             group: 'registro-{{ $quadro->id }}', sort: false, animation: 150, forceFallback: true, fallbackTolerance: 6,
             draggable: '[data-projeto-id]', ghostClass: 'opacity-40',
             onAdd: (evento) => {
               evento.from.insertBefore(evento.item, evento.from.children[evento.oldIndex] ?? null);
               @if ($chave === 'registrado')
                 {{-- Pede confirmação: o botão escondido abaixo leva o projeto e a mensagem; cancelar deixa o cartão onde estava. --}}
                 const botao = document.getElementById('confirmar-registro'), nome = evento.item.querySelector('h3').textContent.trim();
                 botao.dataset.projeto = evento.item.dataset.projetoId;
                 botao.dataset.confirmar = `“${nome}” vai para a última etapa do registro, Registrado.`;
                 botao.click();
               @else
                 $wire.moverRegistro(Number(evento.item.dataset.projetoId), '{{ $chave }}');
               @endif
             },
             {{-- O soltar gera um clique no cartão: ignora esse, senão o projeto abriria. --}}
             onEnd: () => {
               const engolir = (e) => { e.preventDefault(); e.stopImmediatePropagation(); };
               document.addEventListener('click', engolir, { capture: true, once: true });
               setTimeout(() => document.removeEventListener('click', engolir, { capture: true }), 50);
             },
           })"
           @endcan>
        @forelse ($coluna['projetos'] as $projeto)
          @include('registro.cartao', ['projeto' => $projeto, 'completo' => (bool) $expandida])
        @empty
          <p class="flex min-h-22 items-center justify-center rounded-md border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-600">
            Nenhum projeto nesta etapa
          </p>
        @endforelse
      </div>
    </section>
  @endforeach

  {{-- Soltar em "Registrado": a janela de confirmação segura o clique do onAdd neste botão e, confirmado, ele move. --}}
@can('mudar_etapas_registro')
  <button type="button" id="confirmar-registro" hidden data-confirmar="" data-confirmar-titulo="Marcar como registrado?" data-confirmar-botao="Marcar como registrado"
          x-data x-on:click="$wire.moverRegistro(Number($el.dataset.projeto), 'registrado')"></button>
@endcan
</div>
