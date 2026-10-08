{{-- Menu lateral do quadro. No computador fica sempre visível como uma faixa estreita (ícones, semestres
     abreviados e o "+"); um clique nela (ou no botão do topo) expande por cima da página, com os
     nomes completos, contagens e "Novo semestre". No celular some e abre pelo botão de menu do
     cabeçalho. O estado aberto/fechado é o `menu` do x-data em volta (ver quadro-projetos). Os
     links e o formulário funcionam sem expandir — expandir é só para ver mais.
     Espaço reservado embaixo para as opções da conta (sair, perfil) quando houver login. --}}
@php
  $item = 'flex h-10 w-full items-center justify-center gap-3 rounded-md px-2.5 text-[13px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start';
@endphp
<div x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false" aria-hidden="true"
     class="fixed inset-0 z-30 bg-slate-950/20"></div>

{{-- Novo semestre: janela de confirmação. Só existe um próximo semestre possível (a virada segue a
     sequência), então ele vem preenchido; o período sai dele. --}}
<div x-show="novoSemestre" x-cloak x-bind:data-trava-rolagem="novoSemestre" class="fixed inset-0 z-50 flex items-center justify-center p-4"
     x-effect="if (novoSemestre) $nextTick(() => $refs.criarSemestre.focus())">
  <div class="absolute inset-0 bg-slate-950/50" x-on:click="novoSemestre = false" aria-hidden="true"></div>
  <form method="post" action="{{ route('quadros.store') }}" id="novo-semestre" role="dialog" aria-modal="true" aria-labelledby="novo-semestre-titulo"
        class="relative w-full max-w-[30rem] rounded-lg border border-slate-200 bg-white p-6 shadow-[0_24px_64px_rgba(15,23,43,0.25)] sm:p-7">
    @csrf
    <div class="flex items-start justify-between gap-4">
      <div>
        <span class="sobretitulo">Planejamento</span>
        <h2 id="novo-semestre-titulo" class="mt-1 text-xl font-extrabold text-slate-900">Novo semestre</h2>
      </div>
      <button type="button" x-on:click="novoSemestre = false" aria-label="Fechar" class="botao-icone -mt-1 -mr-2">
        <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
      </button>
    </div>
    <p class="mt-4 text-[13px] text-slate-600">Crie o período para começar a organizar os novos projetos. Os projetos de {{ $vigente }} continuam no histórico.</p>

    <label for="novo-semestre-id" class="rotulo-campo mt-4 mb-1.5">Identificação</label>
    <input type="text" id="novo-semestre-id" name="semestre" value="{{ $proximo }}" readonly aria-describedby="novo-semestre-dica" class="campo tabular-nums">
    <p id="novo-semestre-dica" class="mt-1.5 text-xs text-slate-600">Os semestres seguem em ordem: o próximo é sempre este.</p>

    <label for="novo-semestre-periodo" class="rotulo-campo mt-4 mb-1.5">Período</label>
    <input type="text" id="novo-semestre-periodo" value="{{ (new \App\Models\Quadro(['semestre' => $proximo]))->periodo() }}" readonly class="campo">

    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
      <button type="button" x-on:click="novoSemestre = false" class="botao-secundario cursor-pointer">Cancelar</button>
      <button type="submit" x-ref="criarSemestre" class="botao-acao cursor-pointer py-2.5">
        <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
        Criar semestre {{ $proximo }}
      </button>
    </div>
  </form>
</div>

{{-- Ocupa a largura da faixa estreita no fluxo, para o conteúdo não ficar por baixo dela. --}}
<div class="hidden w-[4.25rem] shrink-0 md:block" aria-hidden="true"></div>

<aside id="menu-lateral" aria-label="Menu" x-bind:data-aberto="menu"
       x-on:click="if (! menu && ! $event.target.closest('a, button')) menu = true"
       class="group fixed inset-y-0 left-0 z-30 flex w-[min(17.5rem,85vw)] -translate-x-full flex-col border-r border-slate-200 bg-white px-2 py-5 text-slate-900 transition-[translate,width,box-shadow] duration-200 ease-out data-aberto:translate-x-0 data-aberto:shadow-[12px_0_28px_rgba(15,23,43,0.12)] max-md:invisible max-md:data-aberto:visible md:w-[4.25rem] md:translate-x-0 md:cursor-pointer md:data-aberto:w-61 md:data-aberto:cursor-auto">
  {{-- Logo da CESMAC/CITEC num selo branco fixo (bg-[#fff]: a logo é escura e precisa do branco também
       no modo escuro). É link para o semestre vigente: ao passar o mouse, borda e anel azuis e o
       selo sobe 1px. Com o menu aberto, "CITEC" ao lado. --}}
  <div class="flex h-11 items-center gap-3 px-1 whitespace-nowrap">
    <a href="{{ route('raiz') }}" title="Ir para o semestre vigente"
       class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg border border-slate-200 bg-[#fff] transition-[box-shadow,border-color,translate] duration-150 hover:-translate-y-px hover:border-primary-300 hover:shadow-[0_0_0_3px_var(--color-primary-100)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none motion-reduce:hover:translate-y-0">
      <img src="{{ asset('logo-cesmac-citec.svg') }}" alt="CESMAC CITEC — ir para o semestre vigente" width="35" height="32" class="h-8 w-auto">
    </a>
    <strong class="hidden text-[17px] leading-tight font-extrabold group-data-aberto:block">CITEC</strong>
  </div>

  <button type="button" x-on:click.stop="menu = ! menu" aria-controls="menu-lateral"
          aria-expanded="false" x-bind:aria-expanded="menu ? 'true' : 'false'"
          aria-label="Abrir menu" x-bind:aria-label="menu ? 'Recolher menu' : 'Abrir menu'"
          class="{{ $item }} mt-5 cursor-pointer">
    <svg x-show="! menu" aria-hidden="true" class="size-[18px] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
    <svg x-show="menu" x-cloak aria-hidden="true" class="size-[18px] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="3" width="15" height="14" rx="2"/><path d="M7.5 3v14M13 8l-2 2 2 2"/></svg>
    <span class="hidden group-data-aberto:inline">Recolher menu</span>
  </button>

  <div class="mt-2 flex flex-col gap-1 border-b border-slate-200 pb-4">
    <a href="{{ route('quadros.show', $quadro) }}" wire:click.prevent="fecharPainel" title="Quadro de projetos" class="{{ $item }}">
      <svg aria-hidden="true" class="size-[18px] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1.5" y="2.5" width="3.5" height="11" rx="1"/><rect x="6.25" y="2.5" width="3.5" height="11" rx="1"/><rect x="11" y="2.5" width="3.5" height="11" rx="1"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Quadro de projetos</span>
    </a>
    <a href="{{ route('quadros.show', ['quadro' => $quadro, 'painel' => 'busca']) }}" wire:click.prevent="buscar" x-on:click="menu = false" title="Buscar em todos os semestres" class="{{ $item }}">
      <svg aria-hidden="true" class="size-[18px] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Buscar projetos</span>
    </a>
  </div>

  <nav aria-label="Semestres" class="mt-4 flex min-h-0 flex-1 flex-col overflow-x-hidden overflow-y-auto">
    <p class="hidden justify-between px-2.5 pb-1.5 text-[11px] font-extrabold tracking-wide text-slate-600 uppercase group-data-aberto:flex">
      Semestres <span class="tabular-nums">{{ $quadros->count() }}</span>
    </p>
    <ul class="flex flex-col gap-1">
      @foreach ($quadros as $opcao)
        @php $atual = $opcao->is($quadro); @endphp
        <li wire:key="semestre-{{ $opcao->id }}">
          <a href="{{ route('quadros.show', $opcao) }}" @if ($atual) aria-current="page" @endif title="Semestre {{ $opcao }}"
             class="flex h-12 items-center justify-center gap-3 rounded-md px-1.5 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start {{ $atual ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
            <span aria-hidden="true" class="w-8 shrink-0 text-center text-xs font-extrabold tabular-nums">{{ substr($opcao->semestre, 2) }}</span>
            <span class="sr-only flex-col group-data-aberto:not-sr-only group-data-aberto:flex">
              <strong class="text-xs">Semestre {{ $opcao }}@if ($loop->first)<span class="sr-only"> (vigente)</span>@endif</strong>
              <small class="mt-0.5 text-[11px] {{ $atual ? 'text-primary-700' : 'text-slate-600' }}"><span class="tabular-nums">{{ $opcao->projetos_count }}</span> {{ $opcao->projetos_count === 1 ? 'projeto' : 'projetos' }}</small>
            </span>
          </a>
        </li>
      @endforeach
    </ul>

    <button type="button" id="abrir-novo-semestre" x-on:click.stop="novoSemestre = true" title="Novo semestre ({{ $proximo }})" aria-haspopup="dialog"
            class="mt-1.5 flex h-10 w-full cursor-pointer items-center justify-center gap-3 rounded-md border border-slate-200 bg-white px-2.5 text-[13px] font-semibold whitespace-nowrap text-slate-700 shadow-[var(--shadow-cartao)] hover:border-primary-300 hover:text-primary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start">
      <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Novo semestre</span>
    </button>
  </nav>
</aside>
