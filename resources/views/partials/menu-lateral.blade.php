{{-- Menu lateral do quadro. No computador fica sempre visível como uma faixa estreita (semestres
     abreviados e o "+"); um clique nela (ou no botão do topo) expande por cima da página, com os
     nomes completos, contagens e "Novo semestre". No celular some e abre pelo botão de menu do
     cabeçalho. O estado aberto/fechado é o `menu` do x-data em volta (ver quadro-projetos). Os
     links e o formulário funcionam sem expandir — expandir é só para ver mais.
     Espaço reservado embaixo para as opções da conta (sair, perfil) quando houver login. --}}
<div x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false" aria-hidden="true"
     class="fixed inset-0 z-30 bg-primary-900/30 backdrop-blur-[1px]"></div>

{{-- Ocupa a largura da faixa estreita no fluxo, para o conteúdo não ficar por baixo dela. --}}
<div class="hidden w-16 shrink-0 md:block" aria-hidden="true"></div>

<aside id="menu-lateral" aria-label="Menu" x-bind:data-aberto="menu"
       x-on:click="if (! menu && ! $event.target.closest('a, button')) menu = true"
       class="group fixed inset-y-0 left-0 z-30 flex w-72 -translate-x-full flex-col bg-primary text-white shadow-[4px_0_24px_rgba(25,33,51,0.18)] transition-[translate,width] duration-200 ease-out data-aberto:translate-x-0 max-md:invisible max-md:data-aberto:visible md:w-16 md:translate-x-0 md:cursor-pointer md:data-aberto:w-64 md:data-aberto:cursor-auto">
  <div class="flex h-16 shrink-0 items-center gap-3 px-3">
    <button type="button" x-on:click.stop="menu = ! menu" aria-controls="menu-lateral"
            aria-expanded="false" x-bind:aria-expanded="menu ? 'true' : 'false'"
            aria-label="Abrir menu" x-bind:aria-label="menu ? 'Fechar menu' : 'Abrir menu'"
            class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-md hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-accent">
      <svg x-show="! menu" aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
      <svg x-show="menu" x-cloak aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
    </button>
    <span class="hidden truncate text-sm font-bold group-data-aberto:block">Menu</span>
  </div>

  <nav aria-label="Semestres" class="flex min-h-0 flex-1 flex-col overflow-y-auto overflow-x-hidden px-2 pb-3">
    <p class="hidden px-2 pt-1 pb-2 text-[11px] font-semibold tracking-wider text-white/65 uppercase group-data-aberto:block">Semestres</p>
    <ul class="flex flex-col gap-1">
      @foreach ($quadros as $opcao)
        @php $atual = $opcao->is($quadro); @endphp
        <li wire:key="semestre-{{ $opcao->id }}">
          <a href="{{ route('quadros.show', $opcao) }}" @if ($atual) aria-current="page" @endif title="Semestre {{ $opcao }}"
             class="relative flex h-10 items-center justify-center gap-2 rounded-lg px-2 text-xs font-semibold whitespace-nowrap tabular-nums focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent group-data-aberto:justify-between group-data-aberto:px-3 group-data-aberto:text-sm {{ $atual ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
            @if ($atual)<span class="absolute inset-y-2 left-0 w-1 rounded-full bg-accent" aria-hidden="true"></span>@endif
            <span aria-hidden="true" class="group-data-aberto:hidden">{{ substr($opcao->semestre, 2) }}</span>
            <span class="sr-only group-data-aberto:not-sr-only">{{ $opcao }}@if ($loop->first)<span class="sr-only"> (vigente)</span>@endif</span>
            <span class="hidden rounded-full px-1.5 text-xs font-bold group-data-aberto:inline {{ $atual ? 'bg-accent text-accent-900' : 'bg-white/15 text-white' }}">{{ $opcao->projetos_count }}</span>
          </a>
        </li>
      @endforeach
    </ul>

    <form method="post" action="{{ route('quadros.store') }}" class="mt-2"
          onsubmit="return confirm('Criar o semestre {{ $proximo }}? Os projetos de {{ $vigente }} continuam no histórico.')">
      @csrf
      <input type="hidden" name="semestre" value="{{ $proximo }}">
      <button type="submit" title="Novo semestre ({{ $proximo }})"
              class="flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-white/30 px-2 text-sm font-semibold whitespace-nowrap text-white/85 hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent group-data-aberto:justify-start group-data-aberto:px-3">
        <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
        <span class="sr-only group-data-aberto:not-sr-only">Novo semestre <span class="font-normal text-white/70">({{ $proximo }})</span></span>
      </button>
    </form>
  </nav>

  <div class="shrink-0 border-t border-white/15 p-2">
    <a href="{{ route('projetos.index') }}" title="Buscar em todos os semestres"
       class="flex h-10 items-center justify-center gap-2 rounded-lg px-2 text-sm font-semibold whitespace-nowrap text-white/85 hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent group-data-aberto:justify-start group-data-aberto:px-3">
      <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Buscar em todos</span>
    </a>
  </div>
</aside>
