@php
  $aceita = collect(\App\Models\Anexo::EXTENSOES)->map(fn ($extensao) => ".{$extensao}")->implode(',');
  $posicaoAtual = $fase ? array_search($fase, array_keys($fases), true) : null;
  $registrado = $fase === 'registrado';
  $erroArquivo = $errors->first('arquivo');
  $campoArquivo = "certificado-arquivo-{$projeto->id}";
  $erroId = "certificado-erro-{$projeto->id}";
  // Linha: tracejada e apagada antes da conclusão; azul clara durante o registro; verde quando registrado.
  $linha = match (true) {
    $fase === null => 'border-dashed border-slate-300 bg-slate-50',
    $registrado => 'border-emerald-200 bg-emerald-50/40',
    default => 'border-primary-200 bg-primary-50/40',
  };
  $ponto = match (true) {
    $fase === null => 'bg-slate-300',
    $registrado => 'bg-emerald-700',
    default => 'bg-primary',
  };
  // Baixar/Trocar: 40px de altura no celular (alvo de toque), mais baixos a partir do sm.
  $botao = 'inline-flex min-h-10 cursor-pointer items-center justify-center rounded-md px-3 text-xs font-semibold sm:min-h-8 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
@endphp
{{-- Linha "Registro de software" do cartão Etapas (só leitura; as fases mudam na área de Registro). As
     fases do INPI numa trilha vertical; na fase Registrado (ou se já houver), o certificado. Os textos das
     fases ficam limpos (o ✓ é SVG e o selo "Atual" vem do CSS), e a fase atual leva aria-current. --}}
<section id="registro-no-projeto-{{ $projeto->id }}" aria-labelledby="registro-no-projeto-titulo-{{ $projeto->id }}"
         class="-mx-1 min-w-0 rounded-lg border px-3 py-2.5 {{ $linha }}">
  <div class="flex items-center gap-2.5">
    <span class="size-2.5 shrink-0 rounded-full {{ $ponto }}" aria-hidden="true"></span>
    <h4 id="registro-no-projeto-titulo-{{ $projeto->id }}" class="min-w-0 flex-1 text-sm font-semibold {{ $fase === null ? 'text-slate-600' : 'text-slate-900' }}">Registro de software</h4>
    @if ($fase === null)
      <span class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600">Aguardando</span>
    @else
      <span title="{{ $fases[$fase] }}" class="block max-w-[55%] shrink-0 truncate rounded-full border px-2.5 py-1 text-xs font-semibold {{ \App\Support\Cores::etapaRegistro($fase) }}">{{ $registrado ? '✓ Registrado' : $fases[$fase] }}</span>
    @endif
  </div>

  @if ($fase === null)
    <p class="mt-1 pl-5 text-xs text-slate-600">Começa quando o projeto for concluído.</p>
  @else
    <ol class="mt-2.5 ml-1 border-l-2 border-slate-200 pl-4">
      @foreach ($fases as $chave => $rotulo)
        @php
          $estado = $loop->index < $posicaoAtual ? 'concluida' : ($loop->index === $posicaoAtual ? 'atual' : 'pendente');
          // Registrado é o fim: a fase atual aparece já com o ✓, sem o selo "Atual".
          $feita = $estado === 'concluida' || ($estado === 'atual' && $registrado);
        @endphp
        <li wire:key="fase-registro-{{ $chave }}" data-estado="{{ $estado }}" @if ($estado === 'atual') aria-current="step" @endif
            @class([
              'relative py-1 text-[0.8125rem] leading-snug',
              'text-slate-700' => $feita,
              "font-semibold text-primary-800 after:ml-1.5 after:inline-block after:rounded after:bg-primary-100 after:px-1.5 after:py-0.5 after:align-[0.0625rem] after:text-[0.625rem] after:leading-none after:font-bold after:text-primary-700 after:uppercase after:content-['Atual']" => $estado === 'atual' && ! $registrado,
              'text-slate-500' => $estado === 'pendente',
            ])>
          @if ($feita)
            <span class="absolute top-1.5 -left-[1.4rem] grid size-3.5 place-items-center rounded-full bg-emerald-600 text-white" aria-hidden="true">
              <svg viewBox="0 0 12 12" class="size-2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 6.2 5 8.5l4.5-5"/></svg>
            </span>
          @elseif ($estado === 'atual')
            <span class="absolute top-1.5 -left-[1.4rem] size-3.5 rounded-full border-[3px] border-primary bg-white" aria-hidden="true"></span>
          @else
            <span class="absolute top-1.5 -left-[1.35rem] size-3 rounded-full border-2 border-slate-300 bg-white" aria-hidden="true"></span>
          @endif
          {{ $rotulo }}
        </li>
      @endforeach
    </ol>
  @endif

  @if ($mostraCertificado)
    <div id="certificado-registro-{{ $projeto->id }}" class="mt-3 min-w-0 rounded-md border border-slate-200 bg-white p-3">
      @if ($certificado)
        {{-- Ícone + nome numa linha; Baixar/Trocar vão para baixo quando não cabem ao lado (celular). --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2.5">
          <div class="flex min-w-0 flex-1 basis-48 items-center gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-md bg-emerald-50 text-[0.625rem] font-extrabold text-emerald-700 ring-1 ring-emerald-200" aria-hidden="true">{{ $certificado->rotuloTipo() }}</span>
            <div class="min-w-0 flex-1">
              <h5 class="text-xs font-semibold text-slate-600">Certificado de registro</h5>
              <p id="certificado-nome-{{ $projeto->id }}" class="truncate text-sm font-medium text-slate-900" title="{{ $certificado->nome }}">{{ $certificado->nome }}</p>
              <p class="text-[0.6875rem] text-slate-600">Enviado em {{ $certificado->updated_at->format('d/m/Y') }} · <span class="tabular-nums">{{ $certificado->tamanhoLegivel() }}</span></p>
            </div>
          </div>
          <div class="flex shrink-0 gap-1.5">
            <a href="{{ route('anexos.show', $certificado) }}" target="_blank" rel="noopener" aria-describedby="certificado-nome-{{ $projeto->id }}"
               class="bg-primary text-white hover:bg-primary-800 {{ $botao }}">Baixar</a>
            @if ($podeEnviar)
              <label for="{{ $campoArquivo }}" class="relative border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary {{ $botao }}">
                Trocar<span class="sr-only"> o certificado de registro</span>
                <input type="file" id="{{ $campoArquivo }}" wire:model="arquivo" accept="{{ $aceita }}" class="sr-only"
                       @if ($erroArquivo) aria-invalid="true" aria-describedby="{{ $erroId }}" @endif>
              </label>
            @endif
          </div>
        </div>
      @else
        <h5 class="text-xs font-semibold text-slate-600">Certificado de registro</h5>
        @if ($podeEnviar)
          <label for="{{ $campoArquivo }}"
                 class="relative mt-2 flex min-h-11 cursor-pointer flex-wrap items-center justify-center gap-x-2 gap-y-0.5 rounded-md border border-dashed border-primary-300 px-3 py-2.5 text-center text-sm font-semibold text-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary">
            <svg viewBox="0 0 16 16" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 10.5V2.5M4.75 5.75 8 2.5l3.25 3.25M2.5 13.5h11"/></svg>
            Enviar certificado
            <span class="text-xs font-normal text-slate-600">(PDF ou documento, até {{ \App\Models\Anexo::MAXIMO_KB / 1024 }} MB)</span>
            <input type="file" id="{{ $campoArquivo }}" wire:model="arquivo" accept="{{ $aceita }}" class="sr-only"
                   @if ($erroArquivo) aria-invalid="true" aria-describedby="{{ $erroId }}" @endif>
          </label>
        @else
          <p class="mt-1 text-sm text-slate-600">Certificado ainda não enviado.</p>
        @endif
      @endif
      <p wire:loading wire:target="arquivo" role="status" class="mt-2 text-xs text-slate-600">Enviando certificado…</p>
      @if ($erroArquivo)
        <p id="{{ $erroId }}" class="mt-2 text-xs font-medium text-red-600">{{ $erroArquivo }}</p>
      @endif
    </div>
  @elseif ($erroArquivo)
    {{-- Janela desatualizada: a fase saiu de Registrado em outra tela antes do envio. --}}
    <p class="mt-2 text-xs font-medium text-red-600">{{ $erroArquivo }}</p>
  @endif

  @if ($fase !== null && $veRegistro)
    <div class="mt-1.5 text-right">
      <a href="{{ route('quadros.registro', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id]) }}"
         class="inline-flex min-h-10 items-center rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-800 sm:min-h-0 sm:py-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Ver no Registro →</a>
    </div>
  @endif
</section>
