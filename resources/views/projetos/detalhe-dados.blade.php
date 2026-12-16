{{-- Coluna da direita do detalhe do projeto (quadro e Publicações): dados, anexos e confirmações do cliente. --}}
@include('projetos.campos', ['projeto' => $projeto])
<livewire:anexos-projeto :projeto="$projeto" :key="'anexos-'.$projeto->id" />
<livewire:confirmacoes-cliente :projeto="$projeto" :key="'confirmacoes-'.$projeto->id" />
