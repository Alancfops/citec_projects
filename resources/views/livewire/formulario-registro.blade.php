@php
  $titulos = \App\Registro\LeitorFormulario::TITULOS;
  $data = fn ($valor) => $valor ? \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y') : null;
  $selo = fn (bool $dev) => $dev ? 'bg-primary-100 text-primary-700' : 'bg-slate-100 text-slate-600';
@endphp
{{-- Registro de software (só em projeto concluído): o formulário do NIT preenchido pelo dev. Escolher o
     .docx mostra a prévia; confirmar guarda os dados, completa os nomes dos devs e anexa o arquivo. --}}
<section id="registro-software" aria-labelledby="registro-software-titulo-{{ $projetoId }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h3 id="registro-software-titulo-{{ $projetoId }}" class="text-sm font-semibold text-slate-900">Registro de software</h3>
    @if ($projeto && $etapa === 'ver' && Gate::allows('mudar_etapas_registro'))
      <label for="registro-arquivo-{{ $projeto->id }}"
             class="relative cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary">
        {{ $registro ? 'Enviar outro formulário' : 'Enviar formulário (.docx)' }}
        <input type="file" id="registro-arquivo-{{ $projeto->id }}" wire:model="arquivo" accept=".docx" class="sr-only"
               @error('arquivo') aria-invalid="true" aria-describedby="registro-erro-{{ $projeto->id }}" @enderror>
      </label>
    @endif
  </div>

  @if (! $projeto)
    {{-- Excluído por outra pessoa com a janela aberta. --}}
    <p role="status" class="mt-1.5 text-sm text-slate-600">Este projeto foi excluído. Atualize a página.</p>
  @else
  <p wire:loading wire:target="arquivo" role="status" class="mt-1.5 text-xs text-slate-600">Lendo o formulário…</p>
  @error('arquivo')
    <p id="registro-erro-{{ $projeto->id }}" class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
  @enderror

  @if ($etapa === 'previa')
    <div id="previa-registro" class="mt-3 flex flex-col gap-3" aria-labelledby="previa-registro-titulo">
      <p id="previa-registro-titulo" class="text-[0.8125rem] font-semibold text-slate-700">Confira antes de guardar</p>

      @if ($previa['erroGeral'])
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700">{{ $previa['erroGeral'] }}</p>
      @else
        @if ($previa['substitui'])
          <p class="rounded-md border border-accent-200 bg-accent-50 px-3 py-2 text-[0.8125rem] font-medium text-accent-800">Vai substituir o formulário atual ({{ $previa['substitui'] }}).</p>
        @endif
        @foreach ($previa['avisos'] as $aviso)
          <p class="rounded-md border border-accent-200 bg-accent-50 px-3 py-2 text-[0.8125rem] text-accent-800" wire:key="aviso-{{ $loop->index }}">{{ $aviso }}</p>
        @endforeach

        <dl class="grid gap-x-4 gap-y-0.5 text-[0.8125rem] sm:grid-cols-[max-content_1fr] sm:gap-y-2">
          @foreach ($titulos as $campo => $titulo)
            @php $valor = str_starts_with($campo, 'data_') ? $data($previa['dados'][$campo]) : $previa['dados'][$campo]; @endphp
            <dt class="text-xs font-semibold text-slate-600 sm:text-[0.8125rem]">{{ $titulo }}</dt>
            <dd class="min-w-0 whitespace-pre-line break-words max-sm:mb-2 {{ $valor ? 'text-slate-900' : 'italic text-slate-500' }}">{{ $valor ?? 'não preenchido' }}</dd>
          @endforeach
        </dl>

        <div>
          <p class="text-[0.8125rem] font-semibold text-slate-600">Autores</p>
          @if ($previa['autores'] === [])
            <p class="text-[0.8125rem] italic text-slate-500">Nenhum autor na tabela.</p>
          @else
            <ul class="mt-1 divide-y divide-slate-100 text-[0.8125rem]">
              @foreach ($previa['autores'] as $autor)
                <li class="flex items-center justify-between gap-3 py-1.5" wire:key="previa-autor-{{ $loop->index }}">
                  <span class="min-w-0 text-slate-900">
                    @if ($autor['antes'])
                      {{ $autor['antes'] }} <span aria-hidden="true">→</span><span class="sr-only">passa a ser</span> <strong class="font-semibold">{{ $autor['nome'] }}</strong>
                    @else
                      {{ $autor['nome'] }}
                    @endif
                    @if ($autor['qualificacao'])
                      <span class="block text-xs text-slate-500">{{ $autor['qualificacao'] }}</span>
                    @endif
                  </span>
                  <span class="shrink-0 rounded px-1.5 py-0.5 text-[0.6875rem] font-bold {{ $selo($autor['dev']) }}">{{ $autor['dev'] ? 'dev' : 'autor' }}</span>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      @endif

      <div class="flex flex-col gap-2 sm:flex-row">
        @unless ($previa['erroGeral'])
          <button type="button" wire:click="confirmar" wire:loading.attr="disabled" class="botao-acao flex-1 cursor-pointer py-2">Confirmar e guardar</button>
        @endunless
        <button type="button" wire:click="cancelar" class="botao-secundario cursor-pointer">Cancelar</button>
      </div>
    </div>
  @elseif ($registro)
    <dl class="mt-3 grid gap-x-4 gap-y-0.5 text-[0.8125rem] sm:grid-cols-[max-content_1fr] sm:gap-y-2">
      @foreach ($titulos as $campo => $titulo)
        @php $valor = $registro->{$campo} instanceof \DateTimeInterface ? $registro->{$campo}->format('d/m/Y') : $registro->{$campo}; @endphp
        <dt class="text-xs font-semibold text-slate-600 sm:text-[0.8125rem]">{{ $titulo }}</dt>
        <dd class="min-w-0 whitespace-pre-line break-words max-sm:mb-2 {{ $valor ? 'text-slate-900' : 'italic text-slate-500' }}">{{ $valor ?? 'não preenchido' }}</dd>
      @endforeach
    </dl>
    @if ($registro->autores)
      <p class="mt-3 text-[0.8125rem] font-semibold text-slate-600">Autores</p>
      <ul class="mt-1 divide-y divide-slate-100 text-[0.8125rem]">
        @foreach ($registro->autores as $autor)
          <li class="flex items-center justify-between gap-3 py-1.5" wire:key="autor-{{ $loop->index }}">
            <span class="min-w-0 text-slate-900">{{ $autor['nome'] }}
              @if ($autor['qualificacao'])
                <span class="block text-xs text-slate-500">{{ $autor['qualificacao'] }}</span>
              @endif
            </span>
            <span class="shrink-0 rounded px-1.5 py-0.5 text-[0.6875rem] font-bold {{ $selo($autor['dev']) }}">{{ $autor['dev'] ? 'dev' : 'autor' }}</span>
          </li>
        @endforeach
      </ul>
    @endif
  @else
    <p class="mt-1.5 text-sm text-slate-500">Envie o formulário de registro do NIT preenchido pelo dev: os dados do software e os autores aparecem aqui, e o arquivo vai para os anexos.</p>
  @endif
  @endif
</section>
