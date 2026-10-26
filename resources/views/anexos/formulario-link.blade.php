{{-- Formulário do link (novo ou substituição) num balão que abre para cima, por cima do conteúdo, para a
     janela do projeto não crescer nem ganhar rolagem. Fecha com Esc, Cancelar ou clique fora. --}}
@php $erroUrl = $errors->first('url'); $erroNome = $errors->first('nome'); @endphp
<form wire:submit="salvarLink" id="anexo-link-{{ $projeto->id }}"
      x-data x-init="$nextTick(() => $el.querySelector('input').focus())"
      x-on:keydown.escape.stop="$wire.cancelar()" x-on:click.outside="$wire.cancelar()"
      class="absolute right-0 bottom-full z-30 mb-2 w-[min(24rem,calc(100vw-4rem))] space-y-2.5 rounded-lg border border-slate-200 bg-white p-4 text-left shadow-[0_12px_32px_rgba(15,23,43,0.18)]">
  <p class="text-sm font-semibold text-slate-900">{{ $substituindo ? 'Substituir link' : 'Novo link' }}</p>
  <div>
    <label for="anexo-url-{{ $projeto->id }}" class="rotulo-campo mb-1">Endereço</label>
    <input type="url" id="anexo-url-{{ $projeto->id }}" wire:model="url" placeholder="https://…" autocomplete="off" maxlength="2000"
           @if ($erroUrl) aria-invalid="true" aria-describedby="anexo-url-erro-{{ $projeto->id }}" @endif
           class="campo {{ $erroUrl ? 'campo-com-erro' : '' }}">
    @if ($erroUrl)
      <p id="anexo-url-erro-{{ $projeto->id }}" class="mt-1 text-xs font-medium text-red-600">{{ $erroUrl }}</p>
    @endif
  </div>
  <div>
    <label for="anexo-nome-{{ $projeto->id }}" class="rotulo-campo mb-1">Nome <span class="font-normal text-slate-500">(opcional)</span></label>
    <input type="text" id="anexo-nome-{{ $projeto->id }}" wire:model="nome" placeholder="Ex.: Repositório, Protótipo no Figma" maxlength="255"
           @if ($erroNome) aria-invalid="true" aria-describedby="anexo-nome-erro-{{ $projeto->id }}" @endif
           class="campo {{ $erroNome ? 'campo-com-erro' : '' }}">
    @if ($erroNome)
      <p id="anexo-nome-erro-{{ $projeto->id }}" class="mt-1 text-xs font-medium text-red-600">{{ $erroNome }}</p>
    @endif
  </div>
  <div class="flex gap-2">
    <button type="submit" class="botao-primario flex-1 cursor-pointer px-3 py-1.5 text-xs">{{ $substituindo ? 'Salvar link' : 'Adicionar link' }}</button>
    <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer px-3 py-1.5 text-xs">Cancelar</button>
  </div>
</form>
