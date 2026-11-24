{{-- Menu lateral do quadro. No computador fica sempre visível como uma faixa estreita (ícones, semestres
     abreviados e o "+"); um clique nela (ou no botão do topo) expande por cima da página, com os
     nomes completos, contagens e "Novo semestre". No celular some e abre pelo botão de menu do
     cabeçalho. O estado aberto/fechado é o `menu` do x-data em volta (ver quadro-projetos). Os
     links e o formulário funcionam sem expandir — expandir é só para ver mais.
     Embaixo, a conta: Usuários e permissões (prévia) e Sair.
     Serve às áreas: `$area` = "registro" na de registro de software, "usuarios" na de usuários e
     permissões, "painel" no painel de dados (padrão: desenvolvimento). Fora do quadro, os links não usam
     as ações do Livewire. --}}
@php
  $area ??= 'desenvolvimento';
  $registro = $area === 'registro';
  $noQuadro = ! in_array($area, ['usuarios', 'painel'], true);
  $pendentes = $quadro->pendentesDeRegistro();
  $item = 'flex h-10 w-full items-center justify-center gap-3 rounded-md px-2.5 text-[0.8125rem] font-semibold whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start';
  $cores = fn (bool $ativo = false) => $ativo ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900';
@endphp
<div x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false" aria-hidden="true"
     class="fixed inset-0 z-30 bg-slate-950/20"></div>

@can('semestres')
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
    <p class="mt-4 text-[0.8125rem] text-slate-600">Crie o período para começar a organizar os novos projetos. Os projetos de {{ $semestreVigente }} continuam no histórico.</p>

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
@endcan

{{-- Ocupa a largura da faixa estreita no fluxo, para o conteúdo não ficar por baixo dela. --}}
<div class="hidden w-[4.25rem] shrink-0 md:block" aria-hidden="true"></div>

{{-- Dicas da faixa estreita: um balão só, posicionado ao lado do item com data-dica sob o mouse ou o
     foco (no lugar do title, que demora e some). Com o menu aberto os nomes já aparecem, sem dica. --}}
<aside id="menu-lateral" aria-label="Menu" x-bind:data-aberto="menu"
       x-data="{
         dica: '', dicaY: 0,
         mostrarDica(evento) {
           const alvo = evento.target.closest('[data-dica]');
           if (! alvo || menu) { this.dica = ''; return; }
           const item = alvo.getBoundingClientRect(), menuLateral = $el.getBoundingClientRect();
           this.dica = alvo.dataset.dica;
           this.dicaY = item.top - menuLateral.top + item.height / 2;
         },
       }"
       x-on:mouseover="mostrarDica($event)" x-on:mouseleave="dica = ''" x-on:focusin="mostrarDica($event)" x-on:focusout="dica = ''" x-on:wheel.passive="dica = ''"
       x-on:click="dica = ''; if (! menu && ! $event.target.closest('a, button, summary')) menu = true"
       class="group fixed inset-y-0 left-0 z-30 flex w-[min(17.5rem,85vw)] -translate-x-full flex-col border-r border-slate-200 bg-white px-2 py-5 text-slate-900 transition-[translate,width,box-shadow,visibility] duration-200 ease-out motion-reduce:transition-none data-aberto:translate-x-0 data-aberto:shadow-[12px_0_28px_rgba(15,23,43,0.12)] max-md:invisible max-md:data-aberto:visible md:w-[4.25rem] md:translate-x-0 md:cursor-pointer md:data-aberto:w-61 md:data-aberto:cursor-auto">
  {{-- Logo da CESMAC/CITEC num selo branco fixo (bg-[#fff]: a logo é escura e precisa do branco também
       no modo escuro). É link para o semestre vigente: ao passar o mouse, borda e anel azuis e o
       selo sobe 1px. Com o menu aberto, "CITEC" ao lado. --}}
  <p id="dica-menu" role="tooltip" x-show="dica !== '' && ! menu" x-cloak x-text="dica" x-bind:style="`top: ${dicaY}px`"
     class="pointer-events-none absolute left-full z-40 ml-2 hidden -translate-y-1/2 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap text-slate-50 shadow-[0_8px_24px_rgba(15,23,43,0.2)] md:block"></p>

  <div class="flex h-11 items-center gap-3 px-1 whitespace-nowrap">
    <a href="{{ route('raiz') }}" data-dica="Ir para o semestre vigente"
       class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg border border-slate-200 bg-[#fff] transition-[box-shadow,border-color,translate] duration-150 hover:-translate-y-px hover:border-primary-300 hover:shadow-[0_0_0_3px_var(--color-primary-100)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none motion-reduce:hover:translate-y-0">
      <img src="{{ asset('logo-cesmac-citec.svg') }}" alt="CESMAC CITEC — ir para o semestre vigente" width="35" height="32" class="h-8 w-auto">
    </a>
    <strong class="hidden text-[1.0625rem] leading-tight font-extrabold group-data-aberto:block">CITEC</strong>
  </div>

  <button type="button" x-on:click.stop="menu = ! menu" aria-controls="menu-lateral"
          aria-expanded="false" x-bind:aria-expanded="menu ? 'true' : 'false'"
          aria-label="Abrir menu" x-bind:aria-label="menu ? 'Recolher menu' : 'Abrir menu'" data-dica="Abrir menu"
          class="{{ $item }} {{ $cores() }} mt-5 cursor-pointer">
    <svg x-show="! menu" aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
    <svg x-show="menu" x-cloak aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="3" width="15" height="14" rx="2"/><path d="M7.5 3v14M13 8l-2 2 2 2"/></svg>
    <span class="hidden group-data-aberto:inline">Recolher menu</span>
  </button>

  {{-- Áreas: desenvolvimento (o quadro com as etapas do projeto) e registro de software (os concluídos). --}}
  <nav aria-label="Áreas" class="mt-2 flex flex-col gap-1">
@can('ver_quadro')
    <a href="{{ route('quadros.show', $quadro) }}" @if ($area === 'desenvolvimento') wire:click.prevent="fecharPainel" aria-current="page" @endif data-dica="Desenvolvimento"
       class="{{ $item }} {{ $cores($area === 'desenvolvimento') }}">
      <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1.5" y="2.5" width="3.5" height="11" rx="1"/><rect x="6.25" y="2.5" width="3.5" height="11" rx="1"/><rect x="11" y="2.5" width="3.5" height="11" rx="1"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Desenvolvimento</span>
    </a>
@endcan
    {{-- O número: quantos do semestre estão no registro e ainda não foram registrados. --}}
@can('ver_registro')
    <a href="{{ route('quadros.registro', $quadro) }}" @if ($registro) aria-current="page" @endif data-dica="Registro de software"
       class="relative {{ $item }} {{ $cores($registro) }}">
      <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 1.5h5.5L13 5v9.5H4z"/><path d="M9.5 1.5V5H13"/><circle cx="8.5" cy="9.5" r="2"/><path d="m7.5 11.3-.7 2.7 1.7-.9 1.7.9-.7-2.7"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Registro de software</span>
      @if ($pendentes > 0)
        <span aria-hidden="true" class="pendentes-registro absolute top-0.5 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-primary px-1 text-[0.625rem] leading-none font-bold text-white tabular-nums group-data-aberto:static group-data-aberto:ml-auto group-data-aberto:h-5 group-data-aberto:min-w-5 group-data-aberto:text-[0.6875rem]">{{ $pendentes }}</span>
        <span class="sr-only">({{ $pendentes }} a registrar)</span>
      @endif
    </a>
@endcan
    {{-- Painel de dados: os números do sistema em gráficos (por ora só a CITEC). --}}
@can('ver_painel_dados')
    <a href="{{ route('painel-dados') }}" id="link-painel-dados" @if ($area === 'painel') aria-current="page" @endif data-dica="Painel de dados"
       class="{{ $item }} {{ $cores($area === 'painel') }}">
      <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 14.5h13"/><rect x="2.75" y="8" width="2.5" height="4.5" rx=".75"/><rect x="6.75" y="5" width="2.5" height="7.5" rx=".75"/><rect x="10.75" y="2" width="2.5" height="10.5" rx=".75"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Painel de dados</span>
    </a>
@endcan
  </nav>

  <div class="mt-1 flex flex-col gap-1 border-b border-slate-200 pb-4">
    {{-- Busca geral da área em que se está (no registro, só os concluídos), aberta sobre a própria tela. --}}
    <a href="{{ route($registro ? 'quadros.registro' : 'quadros.show', ['quadro' => $quadro, 'painel' => 'busca']) }}" @if ($noQuadro) wire:click.prevent="buscar" x-on:click="menu = false" @endif
       data-dica="{{ $registro ? 'Buscar no registro' : 'Buscar projetos' }}" class="{{ $item }} {{ $cores() }}">
      <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">{{ $registro ? 'Buscar no registro' : 'Buscar projetos' }}</span>
    </a>
  </div>

  <nav aria-label="Semestres" class="mt-4 flex min-h-0 flex-1 flex-col overflow-x-hidden overflow-y-auto">
    <p class="hidden justify-between px-2.5 pb-1.5 text-[0.6875rem] font-extrabold tracking-wide text-slate-600 uppercase group-data-aberto:flex">
      Semestres <span class="tabular-nums">{{ $quadros->count() }}</span>
    </p>
    {{-- Um grupo por ano (o do semestre aberto expandido, os outros recolhidos); dentro, os semestres
         abreviados (26.1, 26.2) na faixa estreita e por extenso com o menu aberto. O link leva para a
         mesma área em que se está. --}}
    <div class="flex flex-col gap-1">
      @foreach ($quadros->groupBy(fn ($opcao) => substr($opcao->semestre, 0, 4)) as $ano => $doAno)
        <details data-ano="{{ $ano }}" wire:key="ano-{{ $ano }}" wire:ignore.self @if ($doAno->contains(fn ($opcao) => $opcao->is($quadro))) open @endif class="group/ano">
          <summary class="flex h-7 cursor-pointer list-none items-center justify-center gap-1 rounded-md px-1.5 text-[0.6875rem] font-extrabold text-slate-600 tabular-nums hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-between group-data-aberto:px-2.5 [&::-webkit-details-marker]:hidden">
            <span>{{ $ano }}</span>
            <svg aria-hidden="true" class="hidden size-3 transition-transform group-open/ano:rotate-180 group-data-aberto:block" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 4 4 4-4"/></svg>
          </summary>
          <ul class="mt-1 flex flex-col gap-1">
            @foreach ($doAno as $opcao)
              @php $atual = $opcao->is($quadro); @endphp
              <li wire:key="semestre-{{ $opcao->id }}">
                <a href="{{ $registro ? route('quadros.registro', $opcao) : route('quadros.show', $opcao) }}" @if ($atual) aria-current="page" @endif data-dica="Semestre {{ $opcao }}{{ $opcao->ehVigente() ? ' (vigente)' : '' }}"
                   class="flex h-12 items-center justify-center gap-3 rounded-md px-1.5 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start {{ $atual ? 'bg-primary-100 text-primary-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                  {{-- Bolinha: o semestre vigente (o atual do calendário), visível nos dois estados do menu. --}}
                  <span aria-hidden="true" class="relative w-8 shrink-0 text-center text-xs font-extrabold tabular-nums">
                    {{ substr($opcao->semestre, 2) }}
                    @if ($opcao->ehVigente())
                      <span data-vigente class="absolute -top-1 right-0 size-1.5 rounded-full bg-primary ring-2 ring-white"></span>
                    @endif
                  </span>
                  <span class="sr-only flex-col group-data-aberto:not-sr-only group-data-aberto:flex">
                    <strong class="text-xs">Semestre {{ $opcao }}@if ($opcao->ehVigente())<span class="sr-only"> (vigente)</span>@endif</strong>
                    @php $contagem = $registro ? $opcao->registro_count : $opcao->projetos_count; @endphp
                    <small class="mt-0.5 text-[0.6875rem] {{ $atual ? 'text-primary-700' : 'text-slate-600' }}"><span class="tabular-nums">{{ $contagem }}</span> {{ $registro ? 'no registro' : ($contagem === 1 ? 'projeto' : 'projetos') }}</small>
                  </span>
                </a>
              </li>
            @endforeach
          </ul>
        </details>
      @endforeach
    </div>

@can('semestres')
    <button type="button" id="abrir-novo-semestre" x-on:click.stop="novoSemestre = true" data-dica="Novo semestre ({{ $proximo }})" aria-haspopup="dialog"
            class="mt-1.5 flex h-10 w-full cursor-pointer items-center justify-center gap-3 rounded-md border border-slate-200 bg-white px-2.5 text-[0.8125rem] font-semibold whitespace-nowrap text-slate-700 shadow-[var(--shadow-cartao)] hover:border-primary-300 hover:text-primary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary group-data-aberto:justify-start">
      <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
      <span class="sr-only group-data-aberto:not-sr-only">Novo semestre</span>
    </button>
@endcan
  </nav>

  {{-- Conta: quem entrou (nome e perfil), "Usuários e permissões" só para quem gerencia usuários e o
       "Sair" (POST, encerra a sessão). --}}
  @php
    $conta = auth()->user();
    $iniciaisConta = collect(preg_split('/\s+/', trim($conta?->nome ?? '')))->filter()->map(fn ($parte) => mb_substr($parte, 0, 1))->take(2)->implode('');
  @endphp
  <div id="conta-menu" class="mt-3 flex flex-col gap-1 border-t border-slate-200 pt-3">
    <div class="flex h-11 items-center justify-center gap-3 px-1.5 whitespace-nowrap group-data-aberto:justify-start" data-dica="{{ $conta?->nome }}">
      <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-[0.6875rem] font-extrabold text-slate-600 uppercase">{{ $iniciaisConta }}</span>
      <span class="sr-only min-w-0 flex-1 flex-col group-data-aberto:not-sr-only group-data-aberto:flex">
        <strong class="truncate text-xs text-slate-900">{{ $conta?->nome }}</strong>
        <small class="truncate text-[0.6875rem] text-slate-600">Perfil {{ $conta?->nomeDoPerfil() }}</small>
      </span>
    </div>
    @can('gerenciar-usuarios')
      <a href="{{ route('usuarios') }}" @if ($area === 'usuarios') aria-current="page" @endif data-dica="Usuários e permissões"
         class="{{ $item }} {{ $cores($area === 'usuarios') }}">
        <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="7" r="2.75"/><path d="M2.5 16c.6-2.6 2.6-4 5-4s4.4 1.4 5 4"/><circle cx="14" cy="7.5" r="2.25"/><path d="M13.5 12.1c1.9.1 3.4 1.3 4 3.4"/></svg>
        <span class="sr-only group-data-aberto:not-sr-only">Usuários e permissões</span>
      </a>
    @endcan
    <form method="POST" action="{{ route('sair') }}" class="contents">
      @csrf
      <button type="submit" data-dica="Sair" class="{{ $item }} {{ $cores() }} w-full cursor-pointer text-left">
        <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3.5H4.5v13H8M12.5 6.5 16 10l-3.5 3.5M16 10H8"/></svg>
        <span class="sr-only group-data-aberto:not-sr-only">Sair</span>
      </button>
    </form>
  </div>
</aside>
