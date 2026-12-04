// Arrastar e soltar (com suporte a toque) para o quadro de etapas do projeto. O Alpine que vem com o
// Livewire usa window.Sortable no x-init de cada coluna (resources/views/livewire/etapas-projeto.blade.php).
import Sortable from 'sortablejs';

window.Sortable = Sortable;

// Gráficos do Painel de dados (Chart.js num componente Alpine).
import './graficos';
