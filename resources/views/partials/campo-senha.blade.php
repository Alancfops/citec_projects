{{-- Campo de senha das telas de acesso, com o olhinho de mostrar/esconder (um olhinho mostra todas as
     senhas do cartão, como o Cesmaquinho espiando). Recebe $id, $modelo, $autocomplete e $rotulo. --}}
<label for="{{ $id }}" class="rotulo-campo mt-4 mb-1.5">{{ $rotulo }}</label>
<div class="relative">
  <input x-bind:type="mostrando ? 'text' : 'password'" type="password" id="{{ $id }}" wire:model="{{ $modelo }}" autocomplete="{{ $autocomplete }}" data-senha
         @error($modelo) aria-invalid="true" aria-describedby="{{ $id }}-erro" @enderror class="campo pr-11">
  <button type="button" id="mostrar-{{ $id }}" data-senha x-on:click="mostrando = ! mostrando; document.getElementById(@js($id))?.focus(); $nextTick(() => reagir())"
          aria-pressed="false" x-bind:aria-pressed="mostrando.toString()" aria-label="Mostrar senha" x-bind:aria-label="mostrando ? 'Esconder senha' : 'Mostrar senha'"
          class="absolute top-1/2 right-1.5 grid size-8 -translate-y-1/2 cursor-pointer place-items-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-primary">
    <svg aria-hidden="true" class="size-[1.125rem]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M1.5 8s2.4-4.5 6.5-4.5S14.5 8 14.5 8 12.1 12.5 8 12.5 1.5 8 1.5 8Z"/><circle cx="8" cy="8" r="2"/><path x-show="mostrando" x-cloak d="M2 2l12 12"/></svg>
  </button>
</div>
@error($modelo)<p id="{{ $id }}-erro" role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
