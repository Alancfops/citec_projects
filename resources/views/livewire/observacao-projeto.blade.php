<section id="observacao-projeto-{{ $projeto->id }}" aria-labelledby="observacao-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <div class="flex items-center justify-between gap-3">
    <h3 id="observacao-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Observação</h3>
    @if (! $editando && filled($projeto->observacao))
      <button type="button" wire:click="editar" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">Editar</button>
    @endif
  </div>

  @if ($editando)
    @php $erro = $errors->first('texto'); @endphp
    <form wire:submit="salvar" class="mt-2 space-y-2"
          x-data x-init="$nextTick(() => { const campo = $el.querySelector('textarea'); campo.focus(); campo.setSelectionRange(campo.value.length, campo.value.length) })"
          x-on:keydown.escape.stop="$wire.cancelar()">
      <label for="observacao-{{ $projeto->id }}" class="sr-only">Observação do projeto</label>
      <textarea id="observacao-{{ $projeto->id }}" wire:model="texto" rows="4" maxlength="{{ \App\Models\Projeto::MAXIMO_OBSERVACAO }}"
                placeholder="Recados, combinados com o cliente, pendências…"
                @if ($erro) aria-invalid="true" aria-describedby="observacao-erro-{{ $projeto->id }}" @endif
                class="campo resize-y {{ $erro ? 'campo-com-erro' : '' }}">{{ $texto }}</textarea>
      @if ($erro)
        <p id="observacao-erro-{{ $projeto->id }}" class="text-xs font-medium text-red-600">Observação: {{ $erro }}</p>
      @endif
      <div class="flex gap-2">
        <button type="submit" class="botao-primario cursor-pointer px-3 py-1.5 text-xs">Salvar observação</button>
        <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer px-3 py-1.5 text-xs">Cancelar</button>
      </div>
    </form>
  @elseif (filled($projeto->observacao))
    <p class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-slate-800">{{ $projeto->observacao }}</p>
  @else
    <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
      <p class="text-sm text-slate-500">Nenhuma observação.</p>
      <button type="button" wire:click="editar" class="cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">+ Adicionar observação</button>
    </div>
  @endif
</section>
