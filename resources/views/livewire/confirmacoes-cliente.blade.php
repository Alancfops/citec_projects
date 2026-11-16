{{-- Confirmações do cliente (janela do projeto, coluna da direita). A cliente vê os botões; confirmar pede
     certeza na janela do sistema (data-confirmar) e é definitivo para ela. A CITEC vê "Desfazer". --}}
<section id="confirmacoes-cliente" aria-labelledby="confirmacoes-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <h3 id="confirmacoes-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Confirmações do cliente</h3>
  <ul class="mt-3 flex flex-col gap-2">
    @foreach (\App\Models\ConfirmacaoCliente::TIPOS as $tipo => $textos)
      @php $confirmacao = $confirmacoes[$tipo] ?? null; @endphp
      <li data-confirmacao="{{ $tipo }}" wire:key="confirmacao-{{ $tipo }}"
          class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 {{ $confirmacao ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200' }}">
        <span class="min-w-0">
          <span class="flex items-center gap-1.5 text-sm font-semibold {{ $confirmacao ? 'text-emerald-800' : 'text-slate-900' }}">
            @if ($confirmacao)
              <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
            @endif
            {{ $textos['selo'] }}
          </span>
          <span class="block text-xs {{ $confirmacao ? 'text-emerald-700' : 'text-slate-500' }}">
            @if ($confirmacao)
              {{ $confirmacao->autor }} · {{ $confirmacao->created_at->format('d/m/Y H:i') }}
            @else
              Aguardando o cliente
            @endif
          </span>
        </span>

        @if (! $confirmacao && $podeConfirmar)
          <button type="button" wire:click="confirmar('{{ $tipo }}')"
                  data-confirmar-titulo="Você tem certeza?" data-confirmar-botao="{{ $textos['botao'] }}"
                  data-confirmar="{{ $textos['pergunta'] }} Depois disso você não vai poder desfazer."
                  class="botao-acao cursor-pointer px-3 py-1.5 text-xs">{{ $textos['botao'] }}</button>
        @elseif ($confirmacao && $podeDesfazer)
          <button type="button" wire:click="desfazer('{{ $tipo }}')"
                  data-confirmar-titulo="Desfazer a confirmação?" data-confirmar-botao="Desfazer" data-confirmar-perigo
                  data-confirmar="“{{ $textos['selo'] }}” volta para “Aguardando o cliente”. Fica um recado no projeto."
                  class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-primary">Desfazer<span class="sr-only"> {{ $textos['selo'] }}</span></button>
        @endif
      </li>
    @endforeach
  </ul>
</section>
