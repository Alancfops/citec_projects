@php
  $devs = $projeto->devs_responsaveis;
  $iniciais = fn (string $nome) => collect(preg_split('/\s+/', trim($nome)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
  $concluidas = $projeto->etapasConcluidas();
  $completo ??= false;
@endphp
{{-- Cartão do kanban. No pé, as etapas (verde = concluída, azul = atual, amarelo = em revisão).
     Enxuto (quadro inteiro): nome, status (fora "em andamento") e as etapas.
     Completo (etapa expandida): finalidade e status no topo, nome, professor e curso; no pé, as etapas e as iniciais dos devs. --}}
<a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'projeto' => $projeto->id]) }}" id="cartao-projeto-{{ $projeto->id }}"
   data-projeto-id="{{ $projeto->id }}" draggable="false" wire:key="cartao-{{ $projeto->id }}" wire:click.prevent="abrir({{ $projeto->id }})"
   class="group relative block shrink-0 cursor-grab rounded-[7px] border border-slate-200 bg-white px-3.5 pt-3 pb-2.5 shadow-[var(--shadow-cartao)] transition-[translate,border-color] duration-150 hover:-translate-y-0.5 hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:cursor-grabbing motion-reduce:transition-none motion-reduce:hover:translate-y-0">
  @if ($completo)
  <div class="mb-2 flex min-h-4 items-center justify-between gap-2">
    <span class="min-w-0 truncate text-[0.625rem] font-extrabold tracking-wide text-slate-600 uppercase">{{ $projeto->rotuloFinalidade() }}</span>
    @if ($projeto->status !== 'em_andamento')
      <span class="shrink-0 rounded border px-1.5 text-[0.625rem] font-bold {{ \App\Support\Cores::status($projeto->status) }}">{{ $projeto->rotuloStatus() }}</span>
    @else
      {{-- Em andamento não leva selo (é o normal): só o "⋯" de "abrir", como na referência. --}}
      <svg aria-hidden="true" class="size-4 shrink-0 text-slate-900" viewBox="0 0 16 16" fill="currentColor"><circle cx="3.5" cy="8" r="1.3"/><circle cx="8" cy="8" r="1.3"/><circle cx="12.5" cy="8" r="1.3"/></svg>
    @endif
  </div>
  @endif

  <h3 class="line-clamp-3 text-xs leading-[1.55] font-extrabold text-slate-900 2xl:text-[0.8125rem]">{{ $projeto->nome_app ?: $projeto->nome }}</h3>
  {{-- Fora do h3: o arrasto para "Concluídos" lê o título (app ou projeto) do h3. --}}
  @include('projetos.descricao-projeto', ['projeto' => $projeto, 'classe' => 'mt-1 text-[0.6875rem] leading-snug'])
  @if ($completo)
  @if ($projeto->quadro_origem_id)
    <div class="mt-1">@include('projetos.selo-origem', ['projeto' => $projeto])</div>
  @endif
  @if (filled($projeto->professores_texto))
    {{-- Como os devs: todos os nomes no título, já que a linha corta com "…". --}}
    <p data-professores class="mt-2 truncate text-[0.6875rem] text-slate-600" title="{{ $projeto->professores_texto }}">{{ $projeto->professores_texto }}</p>
  @endif
  @if (filled($projeto->curso_setor_solicitante))
    <p class="mt-0.5 truncate text-[0.625rem] text-slate-600">{{ $projeto->curso_setor_solicitante }}</p>
  @endif

  @endif

  @if (! $completo && $projeto->status !== 'em_andamento')
    <span class="mt-2 inline-block max-w-full truncate rounded border px-1.5 text-[0.625rem] font-bold {{ \App\Support\Cores::status($projeto->status) }}">{{ $projeto->rotuloStatus() }}</span>
  @endif

  <div class="mt-3 {{ $completo ? 'border-t border-slate-200 pt-2.5' : '' }}">
    <div class="flex h-[3px] gap-[3px]" aria-hidden="true">
      @foreach ($projeto->etapas as $etapa)
        <span data-etapa="{{ $etapa->nome }}" class="flex-1 rounded-[1px] {{ $etapa->estado === 'pendente' ? 'bg-slate-200' : \App\Support\Cores::ponto($etapa->estado) }}"></span>
      @endforeach
    </div>
    @if ($completo)
    <div class="mt-2 flex items-center justify-between gap-2">
      <span class="text-[0.625rem] text-slate-600 tabular-nums">{{ $concluidas }} de {{ count(\App\Models\Etapa::NOMES) }} etapas</span>
      {{-- Devs: iniciais empilhadas; o nome completo vai no título e no texto para leitores de tela. --}}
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
