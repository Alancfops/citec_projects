{{-- Coluna da esquerda do detalhe do projeto (quadro e Publicações): status, etapas, hash e observação.
     $somenteLeitura esconde o "Marcar como não finalizado" onde a tela não tem essa ação. --}}
<div class="rounded-lg border border-slate-200 bg-white p-4">
  @include('projetos.status', ['projeto' => $projeto, 'somenteLeitura' => $somenteLeitura ?? false])
</div>
<livewire:etapas-projeto :projeto="$projeto" :key="'etapas-resumo-'.$projeto->id" />
<livewire:hash-projeto :projeto="$projeto" :key="'hash-'.$projeto->id" />
<livewire:observacao-projeto :projeto="$projeto" :key="'observacao-'.$projeto->id" />
