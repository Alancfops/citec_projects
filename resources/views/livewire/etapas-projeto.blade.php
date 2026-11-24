@php
  $total = count(\App\Models\Etapa::NOMES);
  // Só uma etapa falta concluir (e o status não está travado em "não finalizado"): concluí-la conclui o projeto.
  $faltando = $etapas->reject->concluida();
  $ultimaQueFalta = $faltando->count() === 1 && $projeto->status !== 'nao_finalizado' ? $faltando->first() : null;
  // Etapas que a conta pode mudar (cada equipe mexe nas suas); nas outras, só o estado.
  $liberadas = collect(\App\Models\Etapa::NOMES)->filter(fn ($nome) => Gate::allows('mudar-etapa', $nome))->all();
@endphp
<div class="min-w-0">
  {{-- Lista compacta com troca rápida de estado (a barra de progresso fica na faixa da janela). --}}
  <section id="etapas-resumo-{{ $projeto->id }}" aria-labelledby="etapas-resumo-titulo" class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4">
    <div class="flex items-baseline justify-between gap-3">
      <h3 id="etapas-resumo-titulo" class="text-sm font-semibold text-slate-900">Etapas</h3>
      <span class="text-xs font-semibold text-slate-600">{{ $concluidas }} de {{ $total }} concluídas</span>
    </div>
    <ol class="divide-y divide-slate-100">
      @foreach ($etapas as $etapa)
        @php $erro = $errors->first("estado.{$etapa->id}"); @endphp
        <li class="py-2" wire:key="resumo-{{ $etapa->id }}">
          <div class="flex items-center gap-2.5">
            <span class="size-2.5 shrink-0 rounded-full {{ \App\Support\Cores::ponto($etapa->estado) }}" aria-hidden="true"></span>
            <span class="nome-etapa min-w-0 flex-1 truncate text-sm font-medium text-slate-900">{{ $etapa->rotuloNome() }}</span>
            @if (in_array($etapa->nome, $liberadas, true))
              @include('etapas.seletor', ['etapa' => $etapa, 'erro' => $erro, 'largura' => 'w-40', 'paraCima' => $loop->remaining < 2,
                'confirmarConclusao' => $etapa->is($ultimaQueFalta) ? "Com esta etapa, todas ficam concluídas e \u{201C}{$projeto->nome}\u{201D} vai para Concluídos." : null])
            @else
              {{-- Sem permissão de mudar: só o estado, na mesma pílula. --}}
              <span class="inline-flex w-40 shrink-0 items-center gap-2 rounded-full border py-1 pr-2 pl-2.5 text-xs font-semibold {{ \App\Support\Cores::estado($etapa->estado) }}">
                <span class="size-2 shrink-0 rounded-full {{ \App\Support\Cores::ponto($etapa->estado) }}" aria-hidden="true"></span>
                {{ \App\Models\Etapa::ROTULOS_ESTADO[$etapa->estado] ?? $etapa->estado }}
              </span>
            @endif
          </div>
          @if ($erro)
            <p class="mt-1 text-xs font-medium text-red-600">{{ $erro }}</p>
          @endif
        </li>
      @endforeach
    </ol>
    <livewire:registro-no-projeto :projeto="$projeto" :key="'registro-no-projeto-'.$projeto->id" />
  </section>
</div>
