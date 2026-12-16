{{-- Janela centralizada sobre o quadro: detalhe do projeto, novo, editar ou importar. Detalhe e
     novo/editar são largos e em duas colunas no computador, para caber sem rolar, e ocupam a tela toda
     no celular; a importação é uma janela branca mais estreita, com margem também no celular.
     Fecha com ✕, Esc ou clique no fundo. --}}
@if (in_array($painel, ['novo', 'importar'], true) || $aberto)
  @php
    $detalhe = $aberto && $painel === '';
    $titulo = match ($painel) { 'novo' => 'Novo projeto', 'editar' => 'Editar projeto', 'importar' => 'Importar projetos', default => $aberto->nome_app ?: $aberto->nome };
    $importar = $painel === 'importar';
  @endphp
  <div class="fixed inset-0 z-40 flex justify-center {{ $importar ? 'items-center p-4' : 'items-stretch sm:items-center' }} sm:p-6" data-trava-rolagem wire:key="painel-{{ $painel }}-{{ $aberto?->id }}"
       x-data x-init="$nextTick(() => ($el.querySelector('[aria-invalid=true]') ?? $refs.fechar).focus({ preventScroll: true }))"
       x-on:keydown.escape.window="$wire.fecharPainel()">
    <div class="absolute inset-0 bg-slate-950/50" wire:click="fecharPainel" aria-hidden="true"></div>
    <aside role="dialog" aria-modal="true" aria-labelledby="painel-titulo{{ $detalhe && filled($aberto->nome_app) ? ' painel-nome-projeto' : '' }}"
           class="relative flex w-full flex-col overflow-y-auto overscroll-contain shadow-[0_24px_64px_rgba(15,23,43,0.25)] {{ $importar ? 'max-h-[calc(100dvh-2rem)] rounded-lg border border-slate-200 bg-white sm:max-w-2xl' : 'bg-slate-50 sm:rounded-lg sm:border sm:border-slate-200 sm:max-w-5xl' }} sm:max-h-[calc(100dvh-3rem)]">
      <div class="bg-white px-6 pt-5 sm:px-7 {{ $painel === 'importar' ? '' : 'border-b border-slate-200 pb-4' }}">
        <div class="flex items-start justify-between gap-4">
          <div class="flex flex-wrap items-center gap-2">
            <span class="sobretitulo tabular-nums">{{ $painel === 'importar' ? 'Arquivos' : "Semestre {$quadro}" }}</span>
            @if ($detalhe)
              @include('projetos.detalhe-selos', ['projeto' => $aberto])
            @endif
          </div>
          <div class="-mt-2 -mr-2 flex shrink-0">
            <button type="button" x-ref="fechar" wire:click="fecharPainel" aria-label="Fechar" class="botao-icone">
              <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
            </button>
          </div>
        </div>

        <h2 id="painel-titulo" class="mt-1 text-xl leading-snug font-extrabold tracking-tight text-balance break-words text-slate-900 sm:text-[1.4rem]">{{ $titulo }}</h2>

        @if ($detalhe)
          @include('projetos.detalhe-resumo', ['projeto' => $aberto])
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
              @include('projetos.detalhe-principal', ['projeto' => $aberto])
            </div>

            {{-- Anexos na coluna da direita: as duas colunas ficam com alturas parecidas. --}}
            <div class="flex min-w-0 flex-col gap-5">
              @include('projetos.detalhe-dados', ['projeto' => $aberto])
            </div>
          </div>
        @endif
      </div>

      {{-- Rodapé de ações travado na base da janela: sticky no <aside> (que é quem rola), o conteúdo passa por
           trás; fundo branco com borda e sombra em cima para separar. Numa linha só, todos com a mesma altura:
           Editar (amarelo, só o lápis) e Excluir (contorno vermelho, só a lixeira) lado a lado, depois o
           Transferir (secundário, do tamanho do conteúdo; no celular só "Transferir"). #painel-rodape é a
           âncora do balão do Transferir, que abre para cima e ocupa a largura da linha no celular. Cada botão
           some sem a permissão; sem nenhuma, o rodapé não aparece. --}}
      @if ($detalhe)
        @canany(['transferir_projetos', 'editar_projetos', 'excluir_projetos'])
          <div class="sticky bottom-0 z-20 border-t border-slate-200 bg-white px-6 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-6px_16px_rgba(15,23,43,0.06)] sm:px-7">
            <div class="relative flex items-center gap-2" id="painel-rodape">
              @can('editar_projetos')
                <button type="button" wire:click="editar" aria-label="Editar projeto" title="Editar projeto" class="botao-acao size-10 shrink-0 cursor-pointer p-0">
                  <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5a2.12 2.12 0 0 1 3 3L7 16l-4 1 1-4 9.5-9.5ZM12 5l3 3"/></svg>
                </button>
              @endcan
              @can('excluir_projetos')
                {{-- Sempre com confirmação (a mesma janela de perigo de antes). --}}
                <button type="button" wire:click="excluir" aria-label="Excluir projeto" title="Excluir projeto"
                        data-confirmar-titulo="Excluir projeto?" data-confirmar-botao="Excluir projeto" data-confirmar-perigo
                        data-confirmar="“{{ $aberto->nome }}” sai do sistema com as etapas, a observação e os anexos (os arquivos são apagados). Não dá para desfazer."
                        class="botao-perigo size-10 shrink-0 p-0">
                  <svg aria-hidden="true" class="size-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 4.5h11M6.5 4.5V3h3v1.5M4 4.5l.6 8.6a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9l.6-8.6M6.75 7v4.5M9.25 7v4.5"/></svg>
                </button>
              @endcan
              @can('transferir_projetos')
                <livewire:transferir-projeto :projeto="$aberto" :key="'transferir-'.$aberto->id" />
              @endcan
            </div>
          </div>
        @endcanany
      @endif
    </aside>
  </div>
@endif
