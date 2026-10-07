{{-- Alcance da busca dentro da barra: "Este semestre" ou "Todos" (os semestres). Botões de rádio com
     visual de seletor segmentado; trocar leva o termo digitado junto. --}}
<fieldset id="escopo" class="flex shrink-0 items-center gap-0.5 border-l border-zinc-200 bg-zinc-50 p-1">
  <legend class="sr-only">Onde buscar</legend>
  @foreach (['semestre' => 'Este semestre', 'todos' => 'Todos'] as $valor => $rotulo)
    <label class="cursor-pointer">
      <input type="radio" name="escopo" value="{{ $valor }}" wire:model.live="escopo" @checked($escopo === $valor) class="peer sr-only">
      <span class="flex h-8 items-center rounded-md px-2.5 text-xs font-semibold whitespace-nowrap text-zinc-600 peer-not-checked:hover:bg-primary-50 peer-not-checked:hover:text-primary-700 peer-checked:bg-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-primary">{{ $rotulo }}</span>
    </label>
  @endforeach
</fieldset>
