@php
  $aceita = collect(\App\Models\Anexo::EXTENSOES)->map(fn ($extensao) => ".{$extensao}")->implode(',');
  $posicaoAtual = $fase ? array_search($fase, array_keys($fases), true) : null;
@endphp
{{-- Linha "Registro de software" do cartão Etapas (só leitura; as fases mudam na área de Registro).
     Versão mínima do backend: o visual da prévia vem do frontend (Task 4 do plano de 23/11/2026). --}}
<section id="registro-no-projeto-{{ $projeto->id }}" aria-labelledby="registro-no-projeto-titulo-{{ $projeto->id }}" class="mt-2 border-t border-slate-100 pt-2">
  <div class="flex items-baseline justify-between gap-2">
    <h4 id="registro-no-projeto-titulo-{{ $projeto->id }}" class="text-sm font-medium text-slate-900">Registro de software</h4>
    @if ($fase === null)
      <span class="text-xs font-semibold text-slate-500">Aguardando</span>
    @else
      <span class="text-xs font-semibold text-slate-700">{{ $fase === 'registrado' ? '✓ Registrado' : $fases[$fase] }}</span>
    @endif
  </div>

  @if ($fase === null)
    <p class="text-xs text-slate-500">Começa quando o projeto for concluído.</p>
  @else
    <ol class="mt-1 text-xs">
      @foreach ($fases as $chave => $rotulo)
        @php $estado = $loop->index < $posicaoAtual ? 'concluida' : ($loop->index === $posicaoAtual ? 'atual' : 'pendente'); @endphp
        <li wire:key="fase-registro-{{ $chave }}" data-estado="{{ $estado }}" @if ($estado === 'atual') aria-current="step" @endif>{{ $rotulo }}</li>
      @endforeach
    </ol>
  @endif

  @if ($mostraCertificado)
    <div id="certificado-registro-{{ $projeto->id }}" class="mt-2">
      <h5 class="text-xs font-semibold text-slate-900">Certificado de registro</h5>
      @if ($certificado)
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="min-w-0 truncate">{{ $certificado->nome }}</span>
          <a href="{{ route('anexos.show', $certificado) }}" target="_blank" rel="noopener">Baixar</a>
          @if ($podeEnviar)
            <label for="certificado-arquivo-{{ $projeto->id }}" class="cursor-pointer">
              Trocar
              <input type="file" id="certificado-arquivo-{{ $projeto->id }}" wire:model="arquivo" accept="{{ $aceita }}" class="sr-only">
            </label>
          @endif
        </div>
      @elseif ($podeEnviar)
        <label for="certificado-arquivo-{{ $projeto->id }}" class="cursor-pointer text-xs">
          Enviar certificado
          <input type="file" id="certificado-arquivo-{{ $projeto->id }}" wire:model="arquivo" accept="{{ $aceita }}" class="sr-only">
        </label>
        <span class="text-xs text-slate-500">(PDF ou documento, até {{ \App\Models\Anexo::MAXIMO_KB / 1024 }} MB)</span>
      @else
        <p class="text-xs text-slate-500">Certificado ainda não enviado.</p>
      @endif
      <p wire:loading wire:target="arquivo" role="status" class="text-xs text-slate-600">Enviando certificado…</p>
      @error('arquivo')
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
      @enderror
    </div>
  @endif

  @if ($fase !== null && $veRegistro)
    <a href="{{ route('quadros.registro', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id]) }}" class="text-xs">Ver no Registro →</a>
  @endif
</section>
