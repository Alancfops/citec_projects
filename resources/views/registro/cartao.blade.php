@php
  $devs = $projeto->devs_responsaveis;
  $iniciais = fn (string $nome) => collect(preg_split('/\s+/', trim($nome)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
  $posicao = $projeto->posicaoNoRegistro();
  $etapas = count(\App\Models\Projeto::ETAPAS_REGISTRO);
  $completo ??= false;
@endphp
{{-- Cartão do registro. No pé, o progresso nas etapas do registro (verde = já passou ou registrado, azul = atual).
     Enxuto (todas as colunas): nome, o selo "Registrado" e o progresso.
     Completo (etapa expandida): finalidade, nome, professor e curso; no pé, o progresso e as iniciais dos devs.
     Abre a janela do projeto por cima do registro. --}}
<a href="{{ route('quadros.registro', ['quadro' => $projeto->quadro_id, ...$filtros, 'projeto' => $projeto->id]) }}" wire:click.prevent="abrir({{ $projeto->id }})" id="cartao-registro-{{ $projeto->id }}"
   data-projeto-id="{{ $projeto->id }}" draggable="false" wire:key="cartao-registro-{{ $projeto->id }}"
   class="group relative block shrink-0 cursor-grab rounded-[7px] border border-slate-200 bg-white px-3.5 pt-3 pb-2.5 shadow-[var(--shadow-cartao)] transition-[translate,border-color] duration-150 hover:-translate-y-0.5 hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:cursor-grabbing motion-reduce:transition-none motion-reduce:hover:translate-y-0">
  @if ($completo)
  <div class="mb-2 flex min-h-4 items-center justify-between gap-2">
    <span class="min-w-0 truncate text-[0.625rem] font-extrabold tracking-wide text-slate-600 uppercase">{{ $projeto->rotuloFinalidade() }}</span>
    @if ($projeto->registrado())
      <span class="shrink-0 rounded border px-1.5 text-[0.625rem] font-bold {{ \App\Support\Cores::etapaRegistro('registrado') }}">Registrado</span>
    @endif
  </div>
  @endif

  <h3 class="line-clamp-3 text-xs leading-[1.55] font-extrabold text-slate-900 2xl:text-[0.8125rem]">{{ $projeto->nome }}</h3>
  @if ($completo)
  @if (filled($projeto->professor_cliente))
    <p class="mt-2 truncate text-[0.6875rem] text-slate-600">{{ $projeto->professor_cliente }}</p>
  @endif
  @if (filled($projeto->curso_setor_solicitante))
    <p class="mt-0.5 truncate text-[0.625rem] text-slate-600">{{ $projeto->curso_setor_solicitante }}</p>
  @endif

  @endif

  @if (! $completo && $projeto->registrado())
    <span class="mt-2 inline-block rounded border px-1.5 text-[0.625rem] font-bold {{ \App\Support\Cores::etapaRegistro('registrado') }}">Registrado</span>
  @endif

  <div class="mt-3 {{ $completo ? 'border-t border-slate-200 pt-2.5' : '' }}">
    <div class="flex h-[3px] gap-[3px]" aria-hidden="true">
      @for ($i = 1; $i <= $etapas; $i++)
        <span data-etapa-registro class="flex-1 rounded-[1px] {{ $i < $posicao || $projeto->registrado() ? 'bg-emerald-700' : ($i === $posicao ? 'bg-primary' : 'bg-slate-200') }}"></span>
      @endfor
    </div>
    @if ($completo)
    <div class="mt-2 flex items-center justify-between gap-2">
      <span class="text-[0.625rem] text-slate-600 tabular-nums">Etapa {{ $posicao }} de {{ $etapas }}</span>
      <span class="flex -space-x-1.5" title="{{ $devs ? $projeto->devs_texto : 'Sem dev definido' }}">
        @forelse (array_slice($devs, 0, 3) as $dev)
          <span aria-hidden="true" class="flex size-[1.375rem] items-center justify-center rounded-full bg-primary-100 text-[0.5rem] font-extrabold text-primary-700 ring-2 ring-white">{{ $iniciais($dev) }}</span>
        @empty
          <span aria-hidden="true" class="flex size-[1.375rem] items-center justify-center rounded-full bg-slate-100 text-[0.5625rem] font-bold text-slate-600 ring-2 ring-white">?</span>
        @endforelse
        <span class="sr-only">Devs: {{ $devs ? $projeto->devs_texto : 'sem dev definido' }}</span>
      </span>
    </div>
    @endif
  </div>
</a>
