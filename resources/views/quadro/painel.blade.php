{{-- Janela centralizada sobre o quadro (tela cheia no celular): detalhe do projeto, novo, editar ou
     importar. Detalhe e formulário (novo/editar) são largos e em duas colunas no computador, para caber
     sem rolar; a importação usa uma janela mais estreita. Fecha com ✕, Esc ou clique no fundo. --}}
@if (in_array($painel, ['novo', 'importar'], true) || $aberto)
  @php
    $detalhe = $aberto && $painel === '';
    $titulo = match ($painel) { 'novo' => 'Novo projeto', 'editar' => 'Editar projeto', 'importar' => 'Importar projetos', default => $aberto->nome };
    $atual = $detalhe ? $aberto->etapaAtual() : null;
    $concluidas = $detalhe ? $aberto->etapasConcluidas() : 0;
  @endphp
  <div class="fixed inset-0 z-40 flex items-stretch justify-center sm:items-center sm:p-6" wire:key="painel-{{ $painel }}-{{ $aberto?->id }}"
       x-data x-init="$nextTick(() => ($el.querySelector('[aria-invalid=true]') ?? $refs.fechar).focus({ preventScroll: true }))"
       x-on:keydown.escape.window="$wire.fecharPainel()">
    <div class="absolute inset-0 bg-primary-900/40 backdrop-blur-[2px]" wire:click="fecharPainel" aria-hidden="true"></div>
    <aside role="dialog" aria-modal="true" aria-labelledby="painel-titulo"
           class="relative flex w-full flex-col overflow-y-auto overscroll-contain bg-zinc-50 shadow-[0_24px_64px_rgba(17,32,65,0.28)] sm:max-h-[calc(100dvh-3rem)] sm:rounded-2xl {{ $painel === 'importar' ? 'sm:max-w-2xl' : 'sm:max-w-5xl' }}">
      <div class="bg-primary px-6 pt-5 pb-5 text-white sm:px-8">
        <div class="flex items-start justify-between gap-4">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-accent px-2 py-0.5 text-xs font-bold text-accent-900 tabular-nums">{{ $quadro }}</span>
            @if ($detalhe && $aberto->rotuloFinalidade())
              <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">{{ $aberto->rotuloFinalidade() }}</span>
            @endif
            @if ($detalhe && $aberto->quadroOrigem)
              <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">Transferido de {{ $aberto->quadroOrigem->semestre }}</span>
            @endif
          </div>
          <button type="button" x-ref="fechar" wire:click="fecharPainel" aria-label="Fechar"
                  class="-mt-1 -mr-2 shrink-0 cursor-pointer rounded-lg p-2 hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-accent">
            <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
          </button>
        </div>

        <h2 id="painel-titulo" class="mt-2.5 text-2xl leading-tight font-extrabold tracking-tight text-balance">{{ $titulo }}</h2>

        @if ($detalhe)
          <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
            <span class="shrink-0 text-sm font-medium">{{ $atual ? "Etapa atual: {$atual->rotuloNome()}" : 'Todas as etapas concluídas' }}</span>
            <div class="flex flex-1 gap-1" role="progressbar" aria-label="Etapas concluídas" aria-valuemin="0" aria-valuenow="{{ $concluidas }}" aria-valuemax="5">
              @foreach ($aberto->etapas as $etapa)
                <span class="h-2 flex-1 rounded-full {{ match ($etapa->estado) { 'concluida' => 'bg-accent', 'pendente' => 'bg-white/20', default => 'bg-accent-300/60' } }}"></span>
              @endforeach
            </div>
            <span class="shrink-0 text-sm text-primary-100 tabular-nums">{{ $concluidas }} de 5 concluídas</span>
          </div>
        @elseif ($painel === 'novo')
          <p class="mt-1 text-sm text-primary-100">Entra no semestre {{ $quadro }} com as 5 etapas pendentes.</p>
        @elseif ($painel === 'importar')
          <p class="mt-1 text-sm text-primary-100">Os projetos da planilha entram no semestre {{ $quadro }}.</p>
        @endif
      </div>

      <div class="px-6 py-6 sm:px-8">
        @if ($painel === 'novo')
          <livewire:formulario-projeto :quadro="$quadro" key="formulario-novo" />
        @elseif ($painel === 'editar')
          <livewire:formulario-projeto :quadro="$quadro" :projeto="$aberto" :key="'formulario-'.$aberto->id" />
        @elseif ($painel === 'importar')
          <livewire:importar-projetos :quadro="$quadro" key="importar" />
        @else
          <div class="grid gap-5 lg:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-5">
              <div class="rounded-lg border border-zinc-200 bg-white p-4">
                @include('projetos.status', ['projeto' => $aberto])
              </div>
              <livewire:etapas-projeto :projeto="$aberto" :key="'etapas-resumo-'.$aberto->id" />
            </div>

            <div class="flex min-w-0 flex-col gap-5">
              <livewire:observacao-projeto :projeto="$aberto" :key="'observacao-'.$aberto->id" />
              @include('projetos.campos', ['projeto' => $aberto])
              <div class="mt-auto flex flex-col gap-2 sm:flex-row">
                <button type="button" wire:click="editar" class="botao-primario cursor-pointer px-6 py-2.5 whitespace-nowrap">Editar projeto</button>
                <div class="flex-1">
                  <livewire:transferir-projeto :projeto="$aberto" :key="'transferir-'.$aberto->id" />
                </div>
              </div>
            </div>
          </div>
        @endif
      </div>
    </aside>
  </div>
@endif
