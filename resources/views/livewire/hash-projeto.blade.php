{{-- Hash do projeto (janela do projeto, coluna da esquerda). Só com o status Concluído e para quem edita projetos;
     fora disso fica só o wrapper raiz (o Livewire precisa dele), com "contents" para não abrir vão no gap-5 da
     coluna. Editável no lugar: "Adicionar hash"/"Editar" abre o campo, Esc cancela. --}}
<div class="contents">
  @if ($visivel)
    <section data-hash-projeto id="hash-projeto-{{ $projeto->id }}" aria-labelledby="hash-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
      <div class="flex items-center justify-between gap-3">
        <h3 id="hash-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Hash</h3>
        @unless ($editando)
          @if (filled($projeto->hash))
            <button type="button" wire:click="editar"
                    class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">Editar<span class="sr-only"> hash</span></button>
          @else
            <button type="button" wire:click="editar"
                    class="cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">+ Adicionar hash</button>
          @endif
        @endunless
      </div>

      @if ($editando)
        @php $erro = $errors->first('hash'); @endphp
        <form wire:submit="salvar" class="mt-2 space-y-2"
              x-data x-init="$nextTick(() => $el.querySelector('input').focus())"
              x-on:keydown.escape.stop="$wire.cancelar()">
          <label for="hash-{{ $projeto->id }}" class="sr-only">Hash do projeto</label>
          <input id="hash-{{ $projeto->id }}" type="text" wire:model="hash" maxlength="{{ \App\Livewire\HashProjeto::MAXIMO }}"
                 autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Cole o hash do código"
                 @if ($erro) aria-invalid="true" aria-describedby="hash-erro-{{ $projeto->id }}" @endif
                 class="campo font-mono text-sm {{ $erro ? 'campo-com-erro' : '' }}">
          @error('hash')
            <p id="hash-erro-{{ $projeto->id }}" class="text-xs font-medium text-red-600">{{ $message }}</p>
          @enderror
          <div class="flex gap-2">
            <button type="submit" class="botao-primario cursor-pointer px-3 py-1.5 text-xs">Salvar</button>
            <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer px-3 py-1.5 text-xs">Cancelar</button>
          </div>
        </form>
      @elseif (filled($projeto->hash))
        <p data-hash-valor class="mt-2 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 font-mono text-xs leading-relaxed break-all text-slate-800">{{ $projeto->hash }}</p>
      @else
        <p class="mt-1.5 text-sm text-slate-500">Nenhum hash registrado.</p>
      @endif
    </section>
  @elseif ($errors->has('hash'))
    {{-- O projeto deixou de estar concluído durante a edição: a seção some, mas o motivo do erro fica à vista. --}}
    <p role="alert" data-hash-erro class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">{{ $errors->first('hash') }}</p>
  @endif
</div>
