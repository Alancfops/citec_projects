{{-- Campo de senha das telas de acesso, com o olhinho de mostrar/esconder (um olhinho mostra todas as
     senhas do cartão, como o Cesmaquinho espiando). Recebe $id, $modelo, $autocomplete e $rotulo; com
     $requisitos, mostra o formato da senha nova, marcando cada item conforme a pessoa digita. --}}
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
@if ($requisitos ?? false)
  @php $minimo = \App\Models\Usuario::TAMANHO_MINIMO_SENHA; $letras = \App\Models\Usuario::LETRAS_SENHA; $numeros = \App\Models\Usuario::NUMEROS_SENHA; @endphp
  <ul id="{{ $id }}-requisitos" class="mt-2 grid gap-1 text-xs text-slate-600 sm:grid-cols-2"
      x-data="{ v: '' }" x-init="document.getElementById(@js($id))?.addEventListener('input', (e) => v = e.target.value)">
    @foreach ([
      ["Pelo menos {$minimo} caracteres", "[...v].length >= {$minimo}"],
      ["{$letras} letras", "(v.match(/\\p{L}/gu) || []).length >= {$letras}"],
      ['1 maiúscula e 1 minúscula', "/\\p{Lu}/u.test(v) && /\\p{Ll}/u.test(v)"],
      ["{$numeros} números", "(v.match(/\\d/g) || []).length >= {$numeros}"],
    ] as [$texto, $condicao])
      <li class="flex items-center gap-1.5" x-bind:class="({{ $condicao }}) && 'font-semibold text-emerald-700'">
        <svg aria-hidden="true" class="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle x-show="! ({{ $condicao }})" cx="8" cy="8" r="5.5"/><path x-show="{{ $condicao }}" x-cloak d="m3.5 8.5 3 3 6-7"/>
        </svg>
        {{ $texto }}<span class="sr-only" x-text="({{ $condicao }}) ? ' (ok)' : ''"></span>
      </li>
    @endforeach
  </ul>
@endif
