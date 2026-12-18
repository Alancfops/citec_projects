{{-- Abaixo do título da janela do projeto (quadro e Publicações). Com nome_app, o título é o app e aqui vem o
     nome do projeto inteiro, sem truncar; depois, a barra das etapas. --}}
@php
  $atual = $projeto->etapaAtual();
  $concluidas = $projeto->etapasConcluidas();
@endphp
@if (filled($projeto->nome_app))
  <p id="painel-nome-projeto" class="mt-1 text-[0.9375rem] leading-snug text-pretty break-words text-slate-600"><span class="sr-only">— </span>{{ $projeto->nome }}</p>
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
