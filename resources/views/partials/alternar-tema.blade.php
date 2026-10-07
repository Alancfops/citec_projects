{{-- Claro/escuro. Sem escolha salva, segue o tema do sistema (inclusive se ele mudar com a página aberta). --}}
<button type="button" id="alternar-tema" wire:ignore
        x-data="{ escuro: document.documentElement.classList.contains('dark') }"
        x-init="matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
          let salvo = null; try { salvo = localStorage.getItem('tema') } catch (_) {}
          if (! salvo) { escuro = e.matches; document.documentElement.classList.toggle('dark', escuro) }
        })"
        x-on:click="escuro = ! escuro; document.documentElement.classList.toggle('dark', escuro); try { localStorage.setItem('tema', escuro ? 'escuro' : 'claro') } catch (_) {}"
        aria-pressed="false" x-bind:aria-pressed="escuro ? 'true' : 'false'"
        aria-label="Modo escuro" x-bind:aria-label="escuro ? 'Modo claro' : 'Modo escuro'"
        x-bind:title="escuro ? 'Mudar para o modo claro' : 'Mudar para o modo escuro'"
        class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-md border border-white/25 text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-accent">
  <svg x-show="! escuro" aria-hidden="true" class="size-[18px]" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 12.2A6.8 6.8 0 0 1 7.8 3.5a6.8 6.8 0 1 0 8.7 8.7Z"/></svg>
  <svg x-show="escuro" x-cloak aria-hidden="true" class="size-[18px]" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10" cy="10" r="3.6"/><path d="M10 1.8v1.8M10 16.4v1.8M1.8 10h1.8M16.4 10h1.8M4.2 4.2l1.3 1.3M14.5 14.5l1.3 1.3M4.2 15.8l1.3-1.3M14.5 5.5l1.3-1.3"/></svg>
</button>
