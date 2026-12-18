@php
  $porPagina = 8;
  $porPaginaTelaGrande = 15; // 5×3 em monitor/TV grande
  $porPaginaRetrato = 8;     // 2×4 na TV em pé
  $porPaginaCelular = 3;     // 1×3 no celular em pé
  $porPaginaCelularCurto = 2; // 1×2 no celular em pé com menos de 820 px de altura
  $porPaginaBaixa = 3;       // 3×1 em tela baixa (celular deitado)
  $segundosPorPagina = 10;
  $rotulosNumeros = [
    'projetos' => 'projetos',
    'devs' => 'desenvolvedores',
    'cursos' => 'cursos e setores atendidos',
  ];
@endphp
{{-- Mural da TV. Tudo em "em" sobre um tamanho de letra que acompanha a largura da tela, para caber igual
     num monitor ou numa TV grande. O "modo" (data-modo, decidido pelo Alpine com a mesma regra do CSS) diz a
     grade e quantos cartões vão por página: "paisagem" 8 (4×2); "tela-grande" (a partir de 2200×1100 px do
     navegador) 15 (5×3) com letra proporcionalmente menor; "retrato" (TV em pé) 8 (2×4); "celular" (até
     639 px de largura) 3 (1×3; 2 abaixo de 820 px de altura), cartões mais justos, com o cabeçalho em duas linhas e os botões só com ícone; "baixa" (até 559 px
     de altura, ex. celular deitado) 3 (3×1). Em retrato e no celular o cabeçalho quebra em duas linhas
     (data-empilhado) e a linha de baixo tem altura fixa, para os controles não empurrarem os cartões. O Alpine troca a página a cada 10 s e,
     ao fim de uma volta (passado pelo menos 1 minuto), recarrega a página inteira para pegar as mudanças.
     Recarregar em vez de wire:poll: o morph do Livewire desfaria o que o Alpine esconde/mostra. Mexer o
     mouse mostra os controles (tema, pausar, anterior/próxima, tela cheia, voltar), que somem depois de
     3 s parado; setas, PageUp/PageDown (passador de slides) e espaço também funcionam. Pausado, nem troca
     de página nem recarrega. Sem atalho no Esc: em modo quiosque levaria o sistema inteiro para a TV. --}}
<div id="mural" data-recarregar-segundos="60" data-total="{{ $projetos->count() }}" data-por-pagina="{{ $porPagina }}"
     data-por-pagina-tela-grande="{{ $porPaginaTelaGrande }}" data-por-pagina-retrato="{{ $porPaginaRetrato }}"
     data-por-pagina-celular="{{ $porPaginaCelular }}" data-por-pagina-celular-curto="{{ $porPaginaCelularCurto }}" data-por-pagina-baixa="{{ $porPaginaBaixa }}" data-segundos-por-pagina="{{ $segundosPorPagina }}"
     data-modo="paisagem" x-bind:data-modo="modo" x-bind:data-empilhado="['retrato', 'celular'].includes(modo)"
     class="group/mural relative grid h-dvh grid-cols-[minmax(0,1fr)] grid-rows-[auto_auto_1fr_auto] gap-[1.1em] overflow-hidden bg-fundo px-[2em] py-[1.6em] text-[clamp(0.75rem,1.05vw,2.2rem)] text-slate-900
            data-[modo=tela-grande]:text-[min(0.74vw,1.32vh)] data-[modo=retrato]:text-[min(2.1vw,1.18vh)] data-[modo=baixa]:text-[min(1.5vw,3.1vh)]
            data-[modo=celular]:gap-[0.8em] data-[modo=celular]:px-[1.1em] data-[modo=celular]:py-[1em] data-[modo=celular]:text-[min(3.6vw,1.72vh)]
            data-[modo=baixa]:gap-[0.8em] data-[modo=baixa]:py-[1em]"
     x-data="{
       pagina: 0, total: {{ $projetos->count() }}, porPagina: {{ $porPagina }}, modo: 'paisagem',
       get paginas() { return Math.max(1, Math.ceil(this.total / this.porPagina)); },
       segundos: {{ $segundosPorPagina }}, recarregarApos: 60, inicio: Date.now(), mexeu: false, parado: null, relogio: null,
       visivel(indice) { return Math.floor(indice / this.porPagina) === this.pagina; },
       pausado: false, escuro: document.documentElement.classList.contains('dark'),
       reiniciarBarra() {
         const barra = this.$refs.tempo;
         if (! barra) return;
         barra.style.transition = 'none'; barra.style.width = '0';
         if (this.pausado) return;
         requestAnimationFrame(() => requestAnimationFrame(() => { barra.style.transition = `width ${this.segundos}s linear`; barra.style.width = '100%'; }));
       },
       iniciarRelogio() { clearInterval(this.relogio); this.relogio = this.pausado ? null : setInterval(() => this.avancar(), this.segundos * 1000); },
       avancar() {
         const proxima = (this.pagina + 1) % this.paginas;
         if (proxima === 0 && Date.now() - this.inicio >= this.recarregarApos * 1000) { window.location.reload(); return; }
         this.pagina = proxima; this.reiniciarBarra();
       },
       // Mudar de página à mão recomeça a contagem da página (e nunca recarrega).
       irPara(passo) { this.pagina = (this.pagina + passo + this.paginas) % this.paginas; this.reiniciarBarra(); this.iniciarRelogio(); },
       alternarPausa() { this.pausado = ! this.pausado; this.reiniciarBarra(); this.iniciarRelogio(); },
       alternarTema() {
         this.escuro = ! this.escuro;
         document.documentElement.classList.toggle('dark', this.escuro);
         try { localStorage.setItem('tema-apresentacao', this.escuro ? 'escuro' : 'claro'); } catch (_) {}
       },
       mexer() { this.mexeu = true; clearTimeout(this.parado); this.parado = setTimeout(() => this.mexeu = false, 3000); },
       telaCheia() { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.(); },
       // Decide o modo (a grade vem do CSS por data-modo) e quantos cartões cabem por página. A ordem importa:
       // celular e tela baixa antes de retrato/paisagem.
       consultas: {
         celular: '(max-width: 639px)', baixa: '(max-height: 559px)', retrato: '(orientation: portrait)',
         'tela-grande': '(min-width: 2200px) and (min-height: 1100px)',
       },
       porModo: { paisagem: {{ $porPagina }}, 'tela-grande': {{ $porPaginaTelaGrande }}, retrato: {{ $porPaginaRetrato }}, celular: {{ $porPaginaCelular }}, baixa: {{ $porPaginaBaixa }} },
       ajustarTela() {
         this.modo = Object.keys(this.consultas).find((modo) => this.mqs[modo].matches) ?? 'paisagem';
         this.porPagina = this.modo === 'celular' && ! this.mqs.alto.matches ? {{ $porPaginaCelularCurto }} : this.porModo[this.modo];
         this.pagina = Math.min(this.pagina, this.paginas - 1);
       },
       init() {
         this.mqs = Object.fromEntries(Object.entries({ ...this.consultas, alto: '(min-height: 820px)' }).map(([modo, consulta]) => [modo, window.matchMedia(consulta)]));
         this.ajustarTela();
         this.ajustarAoMudar = () => { this.ajustarTela(); this.reiniciarBarra(); };
         Object.values(this.mqs).forEach((mq) => mq.addEventListener('change', this.ajustarAoMudar));
         this.reiniciarBarra(); this.iniciarRelogio();
       },
       destroy() {
         clearInterval(this.relogio); clearTimeout(this.parado);
         Object.values(this.mqs ?? {}).forEach((mq) => mq.removeEventListener('change', this.ajustarAoMudar));
       },
     }"
     x-on:mousemove="mexer()"
     x-on:keydown.window="
       if ($event.target.closest('button, a, input')) return; {{-- espaço/Enter já acionam o botão focado --}}
       if (['ArrowRight', 'PageDown'].includes($event.key)) { $event.preventDefault(); irPara(1) }
       else if (['ArrowLeft', 'PageUp'].includes($event.key)) { $event.preventDefault(); irPara(-1) }
       else if ($event.key === ' ') { $event.preventDefault(); alternarPausa() }"
     x-bind:class="mexeu ? '' : 'cursor-none'">

  <header class="flex items-center justify-between gap-[1em] group-data-empilhado/mural:flex-wrap group-data-empilhado/mural:gap-y-[0.6em]">
    <div class="flex min-w-0 items-center gap-[1em]">
      <span class="grid size-[3.4em] shrink-0 group-data-[modo=celular]/mural:size-[2.6em] place-items-center rounded-[0.6em] border border-slate-200 bg-[#fff] p-[0.35em]">
        <img src="{{ asset('logo-cesmac-citec.svg') }}" alt="CESMAC · CITEC" class="max-h-full max-w-full">
      </span>
      <div class="min-w-0">
        <h1 class="text-[1.9em] leading-none font-extrabold tracking-tight group-data-[modo=celular]/mural:text-[1.6em] group-data-[modo=celular]/mural:leading-tight">Projetos do semestre <span class="text-primary dark:text-accent">{{ $quadro }}</span></h1>
        {{-- No celular, só o período (a logo ao lado já diz CESMAC · CITEC): uma linha a menos para os cartões. --}}
        <p class="mt-[0.35em] text-[0.95em] text-slate-600"><span class="group-data-[modo=celular]/mural:hidden">CITEC · Inovação e Tecnologia CESMAC · </span>{{ $quadro->periodo() }}</p>
      </div>
    </div>

    {{-- Página atual; dá lugar aos botões quando o mouse mexe. Empilhado, os dois ficam numa linha de altura fixa. --}}
    <div class="flex shrink-0 items-center justify-end group-data-empilhado/mural:h-[2.4em] group-data-empilhado/mural:w-full group-data-empilhado/mural:justify-between">
    <p class="shrink-0 text-[0.95em] text-slate-600 tabular-nums" x-show="! mexeu && (paginas > 1 || pausado)"
       x-text="`página ${pagina + 1} de ${paginas}` + (pausado ? ' · pausado' : '')"></p>
    @php $controle = 'botao-secundario cursor-pointer gap-[0.45em] px-[0.9em] py-[0.5em] text-[0.95em]'; @endphp
    <div id="controles-apresentacao" class="flex shrink-0 items-center gap-[0.5em]" x-show="mexeu" x-cloak x-transition.opacity>
      <button type="button" id="pagina-anterior" x-on:click="irPara(-1)" x-bind:disabled="paginas < 2" aria-label="Página anterior" title="Página anterior (←)" class="{{ $controle }} disabled:opacity-40">
        <svg aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3 5 8l5 5"/></svg>
      </button>
      <button type="button" id="pausar-apresentacao" x-on:click="alternarPausa()" x-bind:aria-pressed="pausado ? 'true' : 'false'" title="Pausar/continuar (espaço)" class="{{ $controle }}">
        <svg x-show="! pausado" aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="currentColor"><rect x="3.5" y="2.5" width="3" height="11" rx="0.8"/><rect x="9.5" y="2.5" width="3" height="11" rx="0.8"/></svg>
        <svg x-show="pausado" x-cloak aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="currentColor"><path d="M4.5 2.8v10.4a.8.8 0 0 0 1.2.7l8.3-5.2a.8.8 0 0 0 0-1.4L5.7 2.1a.8.8 0 0 0-1.2.7Z"/></svg>
        <span class="group-data-[modo=celular]/mural:sr-only" x-text="pausado ? 'Continuar' : 'Pausar'">Pausar</span>
      </button>
      <button type="button" id="proxima-pagina" x-on:click="irPara(1)" x-bind:disabled="paginas < 2" aria-label="Próxima página" title="Próxima página (→)" class="{{ $controle }} disabled:opacity-40">
        <svg aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg>
      </button>
      <span class="mx-[0.2em] h-[1.6em] w-px bg-slate-200" aria-hidden="true"></span>
      <button type="button" id="alternar-tema-apresentacao" x-on:click="alternarTema()" x-bind:aria-pressed="escuro ? 'true' : 'false'"
              x-bind:title="escuro ? 'Mudar para o modo claro' : 'Mudar para o modo escuro'" class="{{ $controle }}">
        <svg x-show="! escuro" aria-hidden="true" class="size-[1.1em]" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 12.2A6.8 6.8 0 0 1 7.8 3.5a6.8 6.8 0 1 0 8.7 8.7Z"/></svg>
        <svg x-show="escuro" x-cloak aria-hidden="true" class="size-[1.1em]" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10" cy="10" r="3.6"/><path d="M10 1.8v1.8M10 16.4v1.8M1.8 10h1.8M16.4 10h1.8M4.2 4.2l1.3 1.3M14.5 14.5l1.3 1.3M4.2 15.8l1.3-1.3M14.5 5.5l1.3-1.3"/></svg>
        <span class="group-data-[modo=celular]/mural:sr-only" x-text="escuro ? 'Modo claro' : 'Modo escuro'">Modo claro</span>
      </button>
      <button type="button" id="tela-cheia" x-on:click="telaCheia()" class="{{ $controle }}">
        <svg aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6V2h4M14 6V2h-4M2 10v4h4M14 10v4h-4"/></svg>
        <span class="group-data-[modo=celular]/mural:sr-only">Tela cheia</span>
      </button>
      <a href="{{ route('quadros.show', $quadro) }}" id="voltar-ao-sistema" class="{{ $controle }}">
        <svg aria-hidden="true" class="size-[1.1em]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3 5 8l5 5"/></svg>
        <span class="group-data-[modo=celular]/mural:sr-only">Voltar ao sistema</span>
      </a>
    </div>
    </div>
  </header>

  <dl id="numeros-semestre" class="grid grid-cols-3 gap-[1em]">
    @foreach ($rotulosNumeros as $chave => $rotulo)
      <div class="flex items-baseline gap-[0.6em] rounded-[0.8em] border border-slate-200 bg-white px-[1.1em] py-[0.7em] group-data-[modo=celular]/mural:flex-col group-data-[modo=celular]/mural:gap-[0.2em] group-data-[modo=celular]/mural:px-[0.8em] group-data-[modo=celular]/mural:py-[0.45em]">
        <dd class="text-[2.4em] leading-none group-data-[modo=celular]/mural:text-[1.5em] font-extrabold text-primary tabular-nums dark:text-accent">{{ $numeros[$chave] }}</dd>
        <dt class="text-[0.95em] text-slate-600 group-data-[modo=celular]/mural:text-[0.85em] group-data-[modo=celular]/mural:leading-tight">{{ $rotulo }}</dt>
      </div>
    @endforeach
  </dl>

  @if ($projetos->isEmpty())
    <div class="grid place-items-center">
      <p class="text-[1.4em] text-slate-600">Nenhum projeto neste semestre ainda.</p>
    </div>
  @else
    <ul class="grid min-h-0 grid-cols-4 grid-rows-2 gap-[1em] group-data-[modo=tela-grande]/mural:grid-cols-5 group-data-[modo=tela-grande]/mural:grid-rows-3
               group-data-[modo=retrato]/mural:grid-cols-2 group-data-[modo=retrato]/mural:grid-rows-4 group-data-[modo=celular]/mural:grid-cols-1
               group-data-[modo=celular]/mural:gap-[0.7em] group-data-[modo=baixa]/mural:grid-cols-3 group-data-[modo=baixa]/mural:grid-rows-1"
        {{-- No celular, uma linha por cartão da página (3 ou 2, conforme a altura). --}}
        x-bind:style="modo === 'celular' ? { gridTemplateRows: `repeat(${porPagina}, minmax(0, 1fr))` } : {}">
      @foreach ($projetos as $projeto)
        @php
          $atual = $projeto->etapaAtual();
          $solicitante = collect([$projeto->professores_texto, $projeto->curso_setor_solicitante])->filter()->implode(' · ');
          $finalidade = $projeto->rotuloFinalidade();
        @endphp
        <li wire:key="cartao-{{ $projeto->id }}" data-cartao data-indice="{{ $loop->index }}" x-show="visivel({{ $loop->index }})"
            @style(['display: none' => $loop->index >= $porPagina])
            class="flex min-h-0 flex-col gap-[0.6em] overflow-hidden rounded-[0.9em] border border-slate-200 bg-white px-[1.1em] py-[1em] group-data-[modo=celular]/mural:gap-[0.4em] group-data-[modo=celular]/mural:py-[0.7em]">
          {{-- Texto longo não empurra a etapa: nome em até 2 linhas, devs e solicitante em 1 (com "…"). --}}
          <div class="flex min-h-0 flex-1 flex-col gap-[0.35em] overflow-hidden group-data-[modo=celular]/mural:gap-[0.2em]">
            @if ($finalidade)
              <span data-finalidade class="self-start truncate rounded-full bg-primary-100 px-[0.7em] py-[0.15em] text-[0.78em] font-bold text-primary-700">{{ $finalidade }}</span>
            @endif
            <h2 class="line-clamp-2 text-[1.25em] leading-tight font-extrabold" title="{{ $projeto->nome }}">{{ $projeto->nome }}</h2>
            @if (filled($projeto->nome_app))
              <p data-app class="truncate text-[0.85em] font-semibold text-primary-700" title="App: {{ $projeto->nome_app }}"><span class="sr-only">App: </span>{{ $projeto->nome_app }}</p>
            @endif
            @if ($projeto->devs_texto !== '')
              <p data-devs class="truncate text-[0.95em] text-slate-700">{{ $projeto->devs_texto }}</p>
            @endif
            @if ($solicitante !== '')
              <p data-solicitante class="truncate text-[0.85em] text-slate-500">{{ $solicitante }}</p>
            @endif
          </div>
          <div class="shrink-0">
            <p data-etapa-atual class="text-[0.9em] text-slate-600">
              @if ($atual)
                Etapa atual: <strong class="font-bold text-primary dark:text-accent">{{ $atual->rotuloNome() }}</strong>
              @else
                <strong class="font-bold text-emerald-700">✓ Concluído</strong>
              @endif
            </p>
            <div data-barra class="mt-[0.4em] flex gap-[0.3em]" aria-hidden="true">
              {{-- Cada segmento segue o estado da sua etapa (como no quadro), não só a posição da atual. --}}
              @foreach ($projeto->etapas as $etapa)
                <span @class([
                  'h-[0.45em] flex-1 rounded-full',
                  'concluida' => $etapa->concluida(),
                  'bg-primary' => $etapa->concluida() && $atual,
                  'bg-emerald-600' => ! $atual,
                  'atual bg-accent-500 dark:bg-accent' => $atual?->is($etapa),
                  'bg-slate-200' => ! $etapa->concluida() && ! $atual?->is($etapa),
                ])></span>
              @endforeach
            </div>
          </div>
        </li>
      @endforeach
    </ul>
  @endif

  <footer class="flex items-center justify-between gap-[1em] text-[0.85em] text-slate-600">
    <span class="shrink-0 whitespace-nowrap">Atualiza sozinho com o sistema</span>
    <div class="h-[0.3em] w-[14em] min-w-[2em] shrink overflow-hidden rounded-full bg-slate-200" x-show="paginas > 1">
      <div x-ref="tempo" class="h-full w-0 bg-accent"></div>
    </div>
    <div class="flex min-w-0 flex-wrap justify-end gap-[0.5em]" x-show="paginas > 1">
      <template x-for="i in paginas" :key="i">
        <i class="size-[0.6em] rounded-full" x-bind:class="i - 1 === pagina ? 'bg-accent' : 'bg-slate-200'"></i>
      </template>
    </div>
  </footer>
</div>
