{{-- Observações: recados do mais novo ao mais antigo (os 3 últimos + "Ver todas"). Cada um com a equipe, o
     autor e a data; sem editar, e "Remover" (com confirmação) para quem pode. "Novo recado" abre o campo no topo. --}}
<section id="observacao-projeto-{{ $projeto->id }}" aria-labelledby="observacao-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <div class="flex items-center justify-between gap-3">
    <h3 id="observacao-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Observações @if ($total)<span class="font-normal text-slate-500 tabular-nums">({{ $total }})</span>@endif</h3>
    @if (! $escrevendo && Gate::allows('observacoes'))
      <button type="button" wire:click="escrever" class="cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">+ Novo recado</button>
    @endif
  </div>

  @if ($escrevendo)
    @php $erro = $errors->first('texto'); @endphp
    <form wire:submit="salvar" class="mt-2 space-y-2"
          x-data x-init="$nextTick(() => $el.querySelector('textarea').focus())"
          x-on:keydown.escape.stop="$wire.cancelar()">
      <label for="observacao-{{ $projeto->id }}" class="sr-only">Novo recado</label>
      <textarea id="observacao-{{ $projeto->id }}" wire:model="texto" rows="3" maxlength="{{ \App\Models\Recado::MAXIMO }}"
                placeholder="Combinados com o cliente, pendências, avisos para a equipe…"
                @if ($erro) aria-invalid="true" aria-describedby="observacao-erro-{{ $projeto->id }}" @endif
                class="campo resize-y {{ $erro ? 'campo-com-erro' : '' }}">{{ $texto }}</textarea>
      @if ($erro)
        <p id="observacao-erro-{{ $projeto->id }}" class="text-xs font-medium text-red-600">Recado: {{ $erro }}</p>
      @endif
      <div class="flex gap-2">
        <button type="submit" class="botao-primario cursor-pointer px-3 py-1.5 text-xs">Salvar recado</button>
        <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer px-3 py-1.5 text-xs">Cancelar</button>
      </div>
    </form>
  @endif

  @if ($recados->isEmpty())
    @unless ($escrevendo)
      <p class="mt-1.5 text-sm text-slate-500">Nenhuma observação.</p>
    @endunless
  @else
    <ol class="mt-2 divide-y divide-slate-100">
      @foreach ($recados as $recado)
        <li id="recado-{{ $recado->id }}" wire:key="recado-{{ $recado->id }}" class="py-2.5 first:pt-1">
          <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
            <span class="rounded border px-1.5 py-0.5 text-[0.6875rem] font-bold {{ \App\Support\Cores::etiqueta($recado->cor()) }}">{{ $recado->equipe }}</span>
            <span class="font-semibold text-slate-700">{{ $recado->autor }}</span>
            <time datetime="{{ $recado->created_at->toIso8601String() }}" class="tabular-nums">{{ $recado->created_at->format('d/m/Y H:i') }}</time>
            @if ($this->podeRemover($recado))
              <button type="button" wire:click="remover({{ $recado->id }})"
                      data-confirmar-titulo="Remover recado?" data-confirmar-botao="Remover" data-confirmar-perigo
                      data-confirmar="O recado de {{ $recado->autor }} ({{ $recado->created_at->format('d/m/Y H:i') }}) sai das observações. Não dá para desfazer."
                      class="ml-auto cursor-pointer rounded px-1.5 py-0.5 font-semibold text-slate-600 hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-primary">Remover<span class="sr-only"> recado de {{ $recado->autor }}</span></button>
            @endif
          </p>
          <p data-recado-texto class="mt-1 text-sm leading-relaxed whitespace-pre-line break-words text-slate-800">{{ $recado->texto }}</p>
        </li>
      @endforeach
    </ol>
    @if (! $todas && $total > $recados->count())
      <button type="button" wire:click="verTodas" class="mt-1 cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">Ver todas ({{ $total }})</button>
    @endif
  @endif
</section>
