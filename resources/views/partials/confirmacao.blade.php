{{-- Janela de confirmação do sistema, no lugar da caixa do navegador (wire:confirm). Um botão pede
     confirmação marcando data-confirmar (a mensagem) e, opcionais, data-confirmar-titulo,
     data-confirmar-botao e data-confirmar-perigo (botão vermelho, para remover), ou data-confirmar-aviso
     (só avisa: um botão "Entendi" e a ação não acontece, ex.: semestre que não pode sair). O clique é segurado
     antes de chegar ao Livewire; confirmado, o mesmo botão é clicado de novo e o wire:click segue normal.
     Esc, Cancelar ou clique no fundo desistem; o foco começa em Cancelar e volta ao botão no fim. --}}
<div id="confirmacao" x-data="{
       aberta: false, titulo: '', mensagem: '', botao: '', perigo: false, aviso: false, origem: null, liberado: null,
       pedir(evento) {
         const alvo = evento.target.closest('[data-confirmar]');
         if (! alvo || alvo === this.liberado) { this.liberado = null; return; }
         evento.preventDefault();
         evento.stopImmediatePropagation();
         this.origem = alvo;
         this.titulo = alvo.dataset.confirmarTitulo || 'Confirmar';
         this.mensagem = alvo.dataset.confirmar;
         this.botao = alvo.dataset.confirmarBotao || 'Confirmar';
         this.perigo = 'confirmarPerigo' in alvo.dataset;
         this.aviso = 'confirmarAviso' in alvo.dataset;
         this.aberta = true;
         this.$nextTick(() => (this.aviso ? this.$refs.entendi : this.$refs.cancelar).focus());
       },
       fechar() {
         this.aberta = false;
         this.origem?.focus({ preventScroll: true });
       },
       confirmar() {
         const alvo = this.origem;
         this.aberta = false;
         this.liberado = alvo;
         alvo?.click();
       },
     }"
     x-init="document.addEventListener('click', (evento) => pedir(evento), true)">
  <div x-show="aberta" x-cloak x-bind:data-trava-rolagem="aberta" x-transition.opacity.duration.150ms
       class="fixed inset-0 z-50 flex items-center justify-center p-4" x-on:keydown.escape.stop="fechar()">
    <div class="absolute inset-0 bg-slate-950/50" x-on:click="fechar()" aria-hidden="true"></div>
    <div role="alertdialog" aria-modal="true" aria-labelledby="confirmacao-titulo" aria-describedby="confirmacao-mensagem"
         x-on:keydown.tab="if (aviso) { $event.preventDefault(); return } const itens = [$refs.cancelar, $refs.confirmar]; if (document.activeElement === itens[$event.shiftKey ? 0 : 1]) { $event.preventDefault(); itens[$event.shiftKey ? 1 : 0].focus() }"
         class="relative w-full max-w-[26rem] rounded-lg border border-slate-200 bg-white p-6 shadow-[0_24px_64px_rgba(15,23,43,0.25)]">
      <div class="flex items-start gap-3.5">
        <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-full"
              x-bind:class="perigo ? 'bg-red-50 text-red-600' : 'bg-accent-50 text-accent-800'">
          <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3.5 17.5 16.5h-15L10 3.5Z"/><path d="M10 8.5v3.5M10 14.25v.01"/></svg>
        </span>
        <div class="min-w-0">
          <h2 id="confirmacao-titulo" class="text-base font-extrabold text-slate-900" x-text="titulo"></h2>
          <p id="confirmacao-mensagem" class="mt-1.5 text-sm leading-relaxed text-slate-600" x-text="mensagem"></p>
        </div>
      </div>
      <div x-show="aviso" class="mt-6 flex justify-end">
        <button type="button" x-ref="entendi" data-entendi x-on:click="fechar()" class="botao-primario w-full cursor-pointer sm:w-auto">Entendi</button>
      </div>
      <div x-show="! aviso" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" x-ref="cancelar" data-cancelar x-on:click="fechar()" class="botao-secundario cursor-pointer">Cancelar</button>
        <button type="button" x-ref="confirmar" data-confirmar-acao x-on:click="confirmar()" x-text="botao"
                class="inline-flex cursor-pointer items-center justify-center rounded-md px-4 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2"
                x-bind:class="perigo ? 'bg-red-600 text-white hover:bg-red-700 focus-visible:outline-red-600' : 'botao-primario'"></button>
      </div>
    </div>
  </div>
</div>
