{{-- Painel de busca geral: entra pela direita sobre o quadro (tela cheia no celular), sem sair dele.
     Fecha com ✕, Esc ou clique no fundo. O conteúdo (campo, alcance, filtros, resultados) é o
     componente busca-projetos. Ao fechar (ou abrir um projeto daqui) os parâmetros busca* saem da URL:
     são do componente que some, e senão voltariam numa recarga ou num link copiado.
     Serve às duas áreas: `$area` = "registro" busca só os concluídos e abre o resultado no registro. --}}
@php $area ??= 'desenvolvimento'; @endphp
@if ($painel === 'busca')
  <div class="fixed inset-0 z-40 flex justify-end" wire:key="painel-busca" data-trava-rolagem
       x-data="{
         limparUrl() {
           const url = new URL(location.href);
           ['busca', 'busca_status', 'busca_escopo', 'busca_pagina'].forEach((nome) => url.searchParams.delete(nome));
           history.replaceState(history.state, '', url);
         },
         fechar() { this.limparUrl(); $wire.fecharPainel(); },
       }"
       x-init="$nextTick(() => $el.querySelector('#busca')?.focus({ preventScroll: true }))"
       x-on:keydown.escape.window="fechar()" x-on:abrir-projeto.window="limparUrl()">
    <div class="absolute inset-0 bg-slate-950/40" x-on:click="fechar()" aria-hidden="true"></div>
    <section id="painel-busca" role="dialog" aria-modal="true" aria-labelledby="busca-titulo"
             class="relative h-full w-full overflow-y-auto overscroll-contain border-l border-slate-200 bg-slate-50 px-4 py-6 shadow-[-20px_0_50px_rgba(15,23,43,0.16)] sm:w-[min(45rem,calc(100vw-2rem))] sm:px-8 sm:py-8">
      <div class="flex items-start justify-between gap-5">
        <div>
          <span class="sobretitulo">{{ $area === 'registro' ? 'Busca no registro' : 'Busca geral' }}</span>
          <h2 id="busca-titulo" class="mt-1.5 text-[1.4rem] leading-tight font-extrabold tracking-tight text-slate-900 sm:text-[1.6rem]">Encontre qualquer projeto</h2>
          <p class="mt-1.5 text-[0.8125rem] text-slate-600">{{ $area === 'registro' ? 'Projetos no registro de software, por nome, professor ou dev.' : 'Pesquise por nome, professor ou dev sem sair do quadro.' }}</p>
        </div>
        <button type="button" x-on:click="fechar()" aria-label="Fechar busca" class="botao-icone -mt-1 -mr-2">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
        </button>
      </div>

      <div class="mt-6">
        <livewire:busca-projetos :quadro="$quadro" :termo="$q" :area="$area" key="busca-projetos" />
      </div>
    </section>
  </div>
@endif
