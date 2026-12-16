{{-- Status geral: calculado pelas etapas; só "Não finalizado" é marcado à mão. --}}
<div id="status-projeto-{{ $projeto->id }}" class="space-y-2">
  <p class="text-sm font-semibold text-slate-900">Status do projeto</p>
  <div class="flex flex-wrap items-center justify-between gap-3">
    @include('projetos.pilula-status', ['projeto' => $projeto])
    @if (! ($somenteLeitura ?? false) && Gate::allows('editar_projetos'))
    <button type="button" wire:click="alternarNaoFinalizado" class="botao-secundario cursor-pointer px-3 py-1.5 text-xs"
            @unless ($projeto->naoFinalizado())
              data-confirmar-titulo="Marcar como não finalizado?" data-confirmar-botao="Marcar como não finalizado"
              data-confirmar="“{{ $projeto->nome }}” sai do andamento até ser retomado. Dá para desfazer depois com “Retomar projeto”."
            @endunless>
      {{ $projeto->naoFinalizado() ? 'Retomar projeto' : 'Marcar como não finalizado' }}
    </button>
    @endif
  </div>
  @error('status')
    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
  @enderror
</div>
