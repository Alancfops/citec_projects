{{-- O botão fica sempre no lugar, depois de Editar e Excluir no rodapé do painel, do tamanho do conteúdo
     (no celular só "Transferir"; o texto completo fica no aria-label/title); a escolha do semestre abre num
     balão por cima do rodapé (que é a âncora: #painel-rodape é relative), sem empurrar o resto da janela.
     No celular o balão ocupa a largura da linha; do sm em diante, alinha à esquerda do rodapé. --}}
<div class="min-w-0" x-data @if ($aberto) x-on:keydown.escape.stop="$wire.cancelar()" @endif>
  <button type="button" wire:click="{{ $aberto ? 'cancelar' : 'abrir' }}" aria-expanded="{{ $aberto ? 'true' : 'false' }}" aria-controls="transferir-{{ $projeto->id }}" aria-label="Transferir para outro semestre" title="Transferir para outro semestre"
          class="botao-secundario h-10 max-w-full min-w-0 cursor-pointer px-3 py-0 text-[0.8125rem] whitespace-nowrap sm:text-sm">
    <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5h10m0 0-3-3m3 3-3 3M14 11H4m0 0 3-3m-3 3 3 3"/></svg>
    <span class="truncate">Transferir<span class="hidden sm:inline"> para outro semestre</span></span>
  </button>

  @if ($aberto)
    @php $erro = $errors->first('destino'); @endphp
    <form id="transferir-{{ $projeto->id }}" wire:submit="transferir" x-data x-init="$nextTick(() => document.getElementById('semestre-destino').focus())"
          class="absolute inset-x-0 bottom-full z-30 mb-2 space-y-3 sm:right-auto sm:w-80 rounded-lg border border-slate-200 bg-white p-4 shadow-[0_12px_32px_rgba(15,23,43,0.18)]">
      <div class="space-y-1.5">
        <span id="semestre-destino-rotulo" class="rotulo-campo {{ $erro ? 'text-red-600' : '' }}">Transferir para o semestre</span>
        @include('partials.seletor-lista', [
          'id' => 'semestre-destino',
          'rotulo' => 'Semestre de destino',
          'opcoes' => $semestres->mapWithKeys(fn ($semestre) => [$semestre->id => "Semestre {$semestre}"])->all(),
          'atual' => $destino,
          'vazio' => 'Escolha o semestre…',
          'acao' => fn ($valor) => "\$set('destino', '{$valor}')",
          'erro' => (bool) $erro,
          'descricao' => 'semestre-destino-ajuda',
          'classe' => 'campo '.($erro ? 'campo-com-erro' : ''),
        ])
        <p id="semestre-destino-ajuda" class="text-xs {{ $erro ? 'font-medium text-red-600' : 'text-slate-500' }}">
          {{ $erro ?: "O projeto sai de {$projeto->quadro} com etapas, observação e anexos, e passa a mostrar “Transferido de {$projeto->quadro}”." }}
        </p>
      </div>
      <div class="flex gap-2">
        <button type="submit" class="botao-primario flex-1 cursor-pointer">Transferir</button>
        <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer">Cancelar</button>
      </div>
    </form>
  @endif
</div>
