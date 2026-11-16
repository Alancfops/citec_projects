{{-- Apelido do arquivo: balão como o do link, por cima do conteúdo. Vazio volta a mostrar o nome do arquivo.
     Fecha com Esc, Cancelar ou clique fora. --}}
@php $erroApelido = $errors->first('apelido'); @endphp
<form wire:submit="salvarApelido" id="anexo-apelido-{{ $anexo->id }}"
      x-data x-init="$nextTick(() => { const campo = $el.querySelector('input'); campo.focus(); campo.select(); })"
      x-on:keydown.escape.stop="$wire.cancelar()" x-on:click.outside="$wire.cancelar()"
      class="absolute right-0 bottom-full z-30 mb-2 w-[min(24rem,calc(100vw-4rem))] space-y-2.5 rounded-lg border border-slate-200 bg-white p-4 text-left shadow-[0_12px_32px_rgba(15,23,43,0.18)]">
  <p class="text-sm font-semibold text-slate-900">Apelido do arquivo</p>
  <div>
    <label for="anexo-apelido-campo-{{ $anexo->id }}" class="rotulo-campo mb-1">Apelido <span class="font-normal text-slate-500">(opcional)</span></label>
    <input type="text" id="anexo-apelido-campo-{{ $anexo->id }}" wire:model="apelido" placeholder="{{ $anexo->nome }}" maxlength="{{ \App\Models\Anexo::MAXIMO_APELIDO }}"
           aria-describedby="anexo-apelido-dica-{{ $anexo->id }}{{ $erroApelido ? " anexo-apelido-erro-{$anexo->id}" : '' }}"
           @if ($erroApelido) aria-invalid="true" @endif
           class="campo {{ $erroApelido ? 'campo-com-erro' : '' }}">
    <p id="anexo-apelido-dica-{{ $anexo->id }}" class="mt-1 truncate text-xs text-slate-500">Arquivo: {{ $anexo->nome }}. O download continua com esse nome.</p>
    @if ($erroApelido)
      <p id="anexo-apelido-erro-{{ $anexo->id }}" class="mt-1 text-xs font-medium text-red-600">{{ $erroApelido }}</p>
    @endif
  </div>
  <div class="flex gap-2">
    <button type="submit" class="botao-primario flex-1 cursor-pointer px-3 py-1.5 text-xs">Salvar apelido</button>
    <button type="button" wire:click="cancelar" class="botao-texto cursor-pointer px-3 py-1.5 text-xs">Cancelar</button>
  </div>
</form>
