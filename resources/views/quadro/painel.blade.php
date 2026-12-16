{{-- Janela centralizada sobre o quadro: detalhe do projeto, novo, editar ou importar. Detalhe e
     novo/editar são largos e em duas colunas no computador, para caber sem rolar, e ocupam a tela toda
     no celular; a importação é uma janela branca mais estreita, com margem também no celular.
     Fecha com ✕, Esc ou clique no fundo. --}}
@if (in_array($painel, ['novo', 'importar'], true) || $aberto)
  @php
    $detalhe = $aberto && $painel === '';
    $titulo = match ($painel) { 'novo' => 'Novo projeto', 'editar' => 'Editar projeto', 'importar' => 'Importar projetos', default => $aberto->nome };
    $atual = $detalhe ? $aberto->etapaAtual() : null;
    $concluidas = $detalhe ? $aberto->etapasConcluidas() : 0;
    $importar = $painel === 'importar';
  @endphp
  <div class="fixed inset-0 z-40 flex justify-center {{ $importar ? 'items-center p-4' : 'items-stretch sm:items-center' }} sm:p-6" data-trava-rolagem wire:key="painel-{{ $painel }}-{{ $aberto?->id }}"
       x-data x-init="$nextTick(() => ($el.querySelector('[aria-invalid=true]') ?? $refs.fechar).focus({ preventScroll: true }))"
       x-on:keydown.escape.window="$wire.fecharPainel()">
    <div class="absolute inset-0 bg-slate-950/50" wire:click="fecharPainel" aria-hidden="true"></div>
    <aside role="dialog" aria-modal="true" aria-labelledby="painel-titulo"
           class="relative flex w-full flex-col overflow-y-auto overscroll-contain shadow-[0_24px_64px_rgba(15,23,43,0.25)] {{ $importar ? 'max-h-[calc(100dvh-2rem)] rounded-lg border border-slate-200 bg-white sm:max-w-2xl' : 'bg-slate-50 sm:rounded-lg sm:border sm:border-slate-200 sm:max-w-5xl' }} sm:max-h-[calc(100dvh-3rem)]">
      <div class="bg-white px-6 pt-5 sm:px-7 {{ $painel === 'importar' ? '' : 'border-b border-slate-200 pb-4' }}">
        <div class="flex items-start justify-between gap-4">
          <div class="flex flex-wrap items-center gap-2">
            <span class="sobretitulo tabular-nums">{{ $painel === 'importar' ? 'Arquivos' : "Semestre {$quadro}" }}</span>
            @if ($detalhe && $aberto->rotuloFinalidade())
              <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-bold text-slate-600">{{ $aberto->rotuloFinalidade() }}</span>
            @endif
            @if ($detalhe && $aberto->quadroOrigem)
              <span class="rounded bg-accent-50 px-1.5 py-0.5 text-[0.6875rem] font-bold text-accent-800">Transferido de {{ $aberto->quadroOrigem->semestre }}</span>
            @endif
          </div>
          <button type="button" x-ref="fechar" wire:click="fecharPainel" aria-label="Fechar" class="botao-icone -mt-2 -mr-2">
            <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
          </button>
        </div>

        <h2 id="painel-titulo" class="mt-1 text-xl leading-snug font-extrabold tracking-tight text-balance break-words text-slate-900 sm:text-[1.4rem]">{{ $titulo }}</h2>

        {{-- Nome do app em selo logo abaixo do título; o texto quebra (até 120 caracteres) em vez de estourar a janela. --}}
        @if ($detalhe && filled($aberto->nome_app))
          <p id="painel-nome-app" class="mt-2 inline-flex max-w-full items-start gap-1.5 rounded-md bg-primary-50 px-2 py-1 text-[0.8125rem] leading-snug font-bold text-primary-700">
            <svg aria-hidden="true" class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="4" y="1.5" width="8" height="13" rx="1.8"/><path d="M7 12.25h2" stroke-linecap="round"/></svg>
            <span class="min-w-0 break-words"><span class="font-semibold">App:</span> {{ $aberto->nome_app }}</span>
          </p>
        @endif

        @if ($detalhe)
          <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
            <span class="shrink-0 text-[0.8125rem] font-semibold text-slate-700">{{ $atual ? "Etapa atual: {$atual->rotuloNome()}" : 'Todas as etapas concluídas' }}</span>
            <div class="flex h-1.5 flex-1 gap-1" role="progressbar" aria-label="Etapas concluídas" aria-valuemin="0" aria-valuenow="{{ $concluidas }}" aria-valuemax="{{ count(\App\Models\Etapa::NOMES) }}">
              @foreach ($aberto->etapas as $etapa)
                <span class="flex-1 rounded-full {{ $etapa->estado === 'pendente' ? 'bg-slate-200' : \App\Support\Cores::ponto($etapa->estado) }}"></span>
              @endforeach
            </div>
            <span class="shrink-0 text-[0.8125rem] text-slate-600 tabular-nums">{{ $concluidas }} de {{ count(\App\Models\Etapa::NOMES) }} concluídas</span>
          </div>
        @elseif ($painel === 'novo')
          <p class="mt-1 text-[0.8125rem] text-slate-600">Entra no semestre {{ $quadro }}; escolha a etapa em que ele começa.</p>
        @elseif ($painel === 'importar')
          <p class="mt-1 text-[0.8125rem] text-slate-600">Selecione a planilha com os projetos e o semestre em que eles entram.</p>
        @endif
      </div>

      <div class="px-6 sm:px-7 {{ $painel === 'importar' ? 'pt-5 pb-7' : 'py-5' }}">
        @if ($painel === 'novo')
          <livewire:formulario-projeto :quadro="$quadro" :etapa="$etapa" :key="'formulario-novo-'.$etapa" />
        @elseif ($painel === 'editar')
          <livewire:formulario-projeto :quadro="$quadro" :projeto="$aberto" :key="'formulario-'.$aberto->id" />
        @elseif ($painel === 'importar')
          <livewire:importar-projetos :quadro="$quadro" key="importar" />
        @else
          <div class="grid gap-5 lg:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-5">
              <div class="rounded-lg border border-slate-200 bg-white p-4">
                @include('projetos.status', ['projeto' => $aberto])
              </div>
              <livewire:etapas-projeto :projeto="$aberto" :key="'etapas-resumo-'.$aberto->id" />
              <livewire:hash-projeto :projeto="$aberto" :key="'hash-'.$aberto->id" />
              <livewire:observacao-projeto :projeto="$aberto" :key="'observacao-'.$aberto->id" />
            </div>

            {{-- Anexos na coluna da direita: as duas colunas ficam com alturas parecidas, sem vão acima dos botões. --}}
            <div class="flex min-w-0 flex-col gap-5">
              @include('projetos.campos', ['projeto' => $aberto])
              <livewire:anexos-projeto :projeto="$aberto" :key="'anexos-'.$aberto->id" />
              <livewire:confirmacoes-cliente :projeto="$aberto" :key="'confirmacoes-'.$aberto->id" />
              @canany(['editar_projetos', 'transferir_projetos'])
                <div class="mt-auto flex flex-col gap-2 sm:flex-row sm:items-start">
                  @can('editar_projetos')
                    <button type="button" wire:click="editar" class="botao-acao cursor-pointer px-6 py-2.5 whitespace-nowrap">Editar projeto</button>
                  @endcan
                  @can('transferir_projetos')
                    <div class="flex-1">
                      <livewire:transferir-projeto :projeto="$aberto" :key="'transferir-'.$aberto->id" />
                    </div>
                  @endcan
                </div>
              @endcanany
              @can('excluir_projetos')
              {{-- Excluir: separado das ações do dia a dia, com o mesmo contorno vermelho do "Excluir semestre", sempre com confirmação. --}}
              <div class="border-t border-slate-200 pt-4">
                <button type="button" wire:click="excluir"
                        data-confirmar-titulo="Excluir projeto?" data-confirmar-botao="Excluir projeto" data-confirmar-perigo
                        data-confirmar="“{{ $aberto->nome }}” sai do sistema com as etapas, a observação e os anexos (os arquivos são apagados). Não dá para desfazer."
                        class="botao-perigo h-9">
                  <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 4.5h11M6.5 4.5V3h3v1.5M4 4.5l.6 8.6a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9l.6-8.6M6.75 7v4.5M9.25 7v4.5"/></svg>
                  Excluir projeto
                </button>
              </div>
              @endcan
            </div>
          </div>
        @endif
      </div>
    </aside>
  </div>
@endif
