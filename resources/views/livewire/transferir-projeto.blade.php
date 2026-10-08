<div>
  @if (! $aberto)
    <button type="button" wire:click="abrir" class="botao-secundario w-full cursor-pointer whitespace-nowrap">
      <svg aria-hidden="true" class="mr-1.5 size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5h10m0 0-3-3m3 3-3 3M14 11H4m0 0 3-3m-3 3 3 3"/></svg>
      Transferir para outro semestre
    </button>
  @else
    @php $erro = $errors->first('destino'); @endphp
    <form wire:submit="transferir" class="space-y-3 rounded-lg border border-slate-200 bg-white p-4">
      <div class="space-y-1.5">
        <label for="semestre-destino" class="rotulo-campo {{ $erro ? 'text-red-600' : '' }}">Transferir para o semestre</label>
        <div class="relative">
          <select id="semestre-destino" wire:model="destino" @if ($erro) aria-invalid="true" aria-describedby="semestre-destino-ajuda" @endif
                  class="campo cursor-pointer appearance-none pr-9 {{ $erro ? 'campo-com-erro' : '' }}">
            <option value="">Escolha o semestre…</option>
            @foreach ($semestres as $semestre)
              <option value="{{ $semestre->id }}">{{ $semestre }}</option>
            @endforeach
          </select>
          <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="14" height="14" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2">
        </div>
        <p id="semestre-destino-ajuda" class="text-xs {{ $erro ? 'font-medium text-red-600' : 'text-slate-500' }}">
          {{ $erro ?: "O projeto sai de {$projeto->quadro} com etapas e observação, e passa a mostrar “Transferido de {$projeto->quadro}”." }}
        </p>
      </div>
      <div class="flex gap-2">
        <button type="submit" class="botao-primario flex-1 cursor-pointer">Transferir</button>
        <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer">Cancelar</button>
      </div>
    </form>
  @endif
</div>
