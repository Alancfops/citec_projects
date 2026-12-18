{{-- Pílulas das etapas acima do kanban, só no celular (lá as colunas ficam lado a lado e só uma cabe na tela).
     Tocar numa leva o quadro até a coluna; deslizar o quadro marca a etapa à vista (aria-current) e traz a
     pílula dela para a vista. Sem JS, o link #coluna-kanban-{chave} ainda leva à coluna. --}}
<nav id="etapas-kanban" aria-label="Ir para a etapa" class="mb-2 md:hidden"
     x-data="{
       atual: @js(array_key_first($colunas)),
       quadro: null, quadroAgendado: false,
       init() {
         this.quadro = document.getElementById('kanban');
         this.aoRolar = () => {
           if (this.quadroAgendado) return;
           this.quadroAgendado = true;
           requestAnimationFrame(() => { this.quadroAgendado = false; this.marcar(); });
         };
         this.quadro?.addEventListener('scroll', this.aoRolar, { passive: true });
         this.marcar();
       },
       destroy() { this.quadro?.removeEventListener('scroll', this.aoRolar); },
       recuo() { return parseFloat(getComputedStyle(this.quadro).scrollPaddingLeft) || 0; },
       colunas() { return [...this.quadro.querySelectorAll(':scope > [data-coluna-kanban]')]; },
       // A coluna à vista é a mais perto da borda esquerda (onde o snap prende); no fim da rolagem, a última.
       marcar() {
         const quadro = this.quadro;
         if (! quadro) return;
         const colunas = this.colunas();
         if (colunas.length === 0) return;
         const borda = quadro.getBoundingClientRect().left + this.recuo();
         let escolhida = colunas.reduce((melhor, coluna) =>
           Math.abs(coluna.getBoundingClientRect().left - borda) < Math.abs(melhor.getBoundingClientRect().left - borda) ? coluna : melhor);
         if (quadro.scrollLeft > 0 && quadro.scrollLeft >= quadro.scrollWidth - quadro.clientWidth - 2) escolhida = colunas.at(-1);
         this.atual = escolhida.dataset.colunaKanban;
         this.mostrarPilula();
       },
       mostrarPilula() {
         const trilha = this.$refs.trilha, pilula = trilha.querySelector(`[data-ir-etapa='${this.atual}']`);
         if (! pilula) return;
         const fora = pilula.offsetLeft < trilha.scrollLeft || pilula.offsetLeft + pilula.offsetWidth > trilha.scrollLeft + trilha.clientWidth;
         if (fora) trilha.scrollTo({ left: pilula.offsetLeft - (trilha.clientWidth - pilula.offsetWidth) / 2 });
       },
       ir(chave) {
         const coluna = this.quadro?.querySelector(`[data-coluna-kanban='${chave}']`);
         if (! coluna) return;
         const suave = ! matchMedia('(prefers-reduced-motion: reduce)').matches;
         const destino = this.quadro.scrollLeft + coluna.getBoundingClientRect().left - this.quadro.getBoundingClientRect().left - this.recuo();
         this.quadro.scrollTo({ left: destino, behavior: suave ? 'smooth' : 'auto' });
         this.atual = chave;
       },
     }">
  <div x-ref="trilha" class="relative flex gap-1 overflow-x-auto px-4 pb-1 [scrollbar-width:none]">
    @foreach ($colunas as $chave => $coluna)
      <a href="#coluna-kanban-{{ $chave }}" data-ir-etapa="{{ $chave }}" wire:key="ir-etapa-{{ $chave }}"
         x-on:click.prevent="ir(@js($chave))"
         @if ($loop->first) aria-current="true" @endif x-bind:aria-current="atual === @js($chave) ? 'true' : null"
         @class(['inline-flex h-10 shrink-0 items-center gap-1.5 rounded px-3 text-[0.8125rem] font-semibold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary',
                 'bg-primary-100 text-primary-700' => $loop->first, 'text-slate-700' => ! $loop->first])
         x-bind:class="{ 'bg-primary-100 text-primary-700': atual === @js($chave), 'text-slate-700': atual !== @js($chave) }">
        {{ $coluna['rotulo'] }}
        <span @class(['text-[0.6875rem] font-normal tabular-nums', 'text-slate-600' => ! $loop->first]) x-bind:class="{ 'text-slate-600': atual !== @js($chave) }">{{ $coluna['projetos']->count() }}</span>
      </a>
    @endforeach
  </div>
</nav>
