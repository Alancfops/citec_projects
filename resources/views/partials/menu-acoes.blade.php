{{-- Celular: as ações do cabeçalho num menu "⋯" (Exportar, Importar, tema), como no design de
     26/10/2026. No computador elas ficam à vista no cabeçalho. Recebe, opcional, $importar (endereço
     do painel de importar; o registro não importa) e $exportar (false esconde o Exportar). --}}
@php
  $item = 'flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50 focus-visible:bg-slate-50 focus-visible:outline-none';
@endphp
<details id="menu-acoes" class="relative md:hidden" x-data x-on:click.outside="$el.removeAttribute('open')">
  <summary class="botao-icone list-none [&::-webkit-details-marker]:hidden" aria-label="Mais ações">
    <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="currentColor"><circle cx="4.5" cy="10" r="1.5"/><circle cx="10" cy="10" r="1.5"/><circle cx="15.5" cy="10" r="1.5"/></svg>
  </summary>
  <div class="absolute right-0 z-30 mt-1 w-60 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-[0_8px_24px_rgba(15,23,43,0.12)]">
    @if ($exportar ?? true)
    <button type="button" aria-haspopup="dialog" aria-controls="janela-exportar" x-on:click="$el.closest('details').removeAttribute('open'); exportar = true" class="{{ $item }}">
      <svg aria-hidden="true" class="size-[1.125rem]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10V2m0 0L5 5m3-3 3 3M3 12v1.5h10V12"/></svg>
      Exportar
    </button>
    @endif
    @isset($importar)
      <a href="{{ $importar }}" wire:click.prevent="importar" x-on:click="$el.closest('details').removeAttribute('open')" class="{{ $item }}">
        <svg aria-hidden="true" class="size-[1.125rem]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v8m0 0L5 7m3 3 3-3M3 12v1.5h10V12"/></svg>
        Importar
      </a>
    @endisset
    <div class="my-1 border-t border-slate-100" role="separator"></div>
    @include('partials.alternar-tema', ['comoItem' => true, 'classe' => $item])
  </div>
</details>
