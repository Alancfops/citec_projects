@php
  $devs = $projeto->devs_responsaveis;
  $iniciais = fn (string $nome) => collect(preg_split('/\s+/', trim($nome)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
  $cliente = collect([$projeto->professor_cliente, $projeto->curso_setor_solicitante])->filter()->implode(', ');
@endphp
{{-- Cartão compacto do kanban (~100 px): o essencial em pouca altura, para caber mais projetos por coluna. --}}
<a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'projeto' => $projeto->id]) }}" id="cartao-projeto-{{ $projeto->id }}"
   data-projeto-id="{{ $projeto->id }}" draggable="false" wire:key="cartao-{{ $projeto->id }}" wire:click.prevent="abrir({{ $projeto->id }})"
   class="group relative block cursor-grab rounded-lg border border-zinc-200 bg-white px-3 py-2.5 shadow-[0_1px_2px_rgba(28,53,105,0.06)] hover:border-primary-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:cursor-grabbing">
  @if ($projeto->rotuloFinalidade() || $projeto->status !== 'em_andamento')
    <div class="mb-1 flex items-center justify-between gap-2">
      <span class="min-w-0 truncate text-[11px] font-semibold text-primary-700">{{ $projeto->rotuloFinalidade() }}</span>
      @if ($projeto->status !== 'em_andamento')
        <span class="shrink-0 rounded border px-1.5 text-[11px] font-semibold {{ \App\Support\Cores::status($projeto->status) }}">{{ $projeto->rotuloStatus() }}</span>
      @endif
    </div>
  @endif

  <h3 class="line-clamp-2 text-sm leading-snug font-semibold text-zinc-900 group-hover:text-primary">{{ $projeto->nome }}</h3>
  @if ($projeto->quadro_origem_id)
    <div class="mt-0.5">@include('projetos.selo-origem', ['projeto' => $projeto])</div>
  @endif
  @if ($cliente !== '')
    <p class="truncate text-xs text-zinc-600">{{ $cliente }}</p>
  @endif

  <div class="mt-2 flex items-center gap-2">
    <div class="flex flex-1 gap-0.5" aria-hidden="true">
      @foreach ($projeto->etapas as $etapa)
        <span data-etapa="{{ $etapa->nome }}" class="h-1 flex-1 rounded-full {{ $etapa->estado === 'pendente' ? 'bg-zinc-200' : \App\Support\Cores::ponto($etapa->estado) }}"></span>
      @endforeach
    </div>
    <span class="text-[11px] font-semibold text-zinc-600 tabular-nums">{{ $projeto->etapasConcluidas() }} de 5</span>
    {{-- Devs: iniciais empilhadas; o nome completo vai no título e no texto para leitores de tela. --}}
    <span class="flex -space-x-1.5" title="{{ $devs ? $projeto->devs_texto : 'Sem dev definido' }}">
      @forelse (array_slice($devs, 0, 3) as $dev)
        <span aria-hidden="true" class="flex size-5 items-center justify-center rounded-full bg-secondary-100 text-[9px] font-bold text-secondary-800 ring-2 ring-white">{{ $iniciais($dev) }}</span>
      @empty
        <span aria-hidden="true" class="flex size-5 items-center justify-center rounded-full bg-zinc-100 text-[9px] font-bold text-zinc-600 ring-2 ring-white">?</span>
      @endforelse
      <span class="sr-only">Devs: {{ $devs ? $projeto->devs_texto : 'sem dev definido' }}</span>
    </span>
  </div>
</a>
