{{-- Abaixo do título da janela do projeto (quadro e Publicações): o nome do app em selo (o texto quebra, até
     120 caracteres, em vez de estourar a janela) e a barra das etapas. --}}
@php
  $atual = $projeto->etapaAtual();
  $concluidas = $projeto->etapasConcluidas();
@endphp
@if (filled($projeto->nome_app))
  <p id="painel-nome-app" class="mt-2 inline-flex max-w-full items-start gap-1.5 rounded-md bg-primary-50 px-2 py-1 text-[0.8125rem] leading-snug font-bold text-primary-700">
    <svg aria-hidden="true" class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="4" y="1.5" width="8" height="13" rx="1.8"/><path d="M7 12.25h2" stroke-linecap="round"/></svg>
    <span class="min-w-0 break-words"><span class="font-semibold">App:</span> {{ $projeto->nome_app }}</span>
  </p>
@endif

<div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
  <span class="shrink-0 text-[0.8125rem] font-semibold text-slate-700">{{ $atual ? "Etapa atual: {$atual->rotuloNome()}" : 'Todas as etapas concluídas' }}</span>
  <div class="flex h-1.5 flex-1 gap-1" role="progressbar" aria-label="Etapas concluídas" aria-valuemin="0" aria-valuenow="{{ $concluidas }}" aria-valuemax="{{ count(\App\Models\Etapa::NOMES) }}">
    @foreach ($projeto->etapas as $etapa)
      <span class="flex-1 rounded-full {{ $etapa->estado === 'pendente' ? 'bg-slate-200' : \App\Support\Cores::ponto($etapa->estado) }}"></span>
    @endforeach
  </div>
  <span class="shrink-0 text-[0.8125rem] text-slate-600 tabular-nums">{{ $concluidas }} de {{ count(\App\Models\Etapa::NOMES) }} concluídas</span>
</div>
