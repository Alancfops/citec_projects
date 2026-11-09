<?php

namespace App\Livewire;

use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Modo apresentação: o mural do semestre para a TV da CITEC (vitrine para quem é de fora). Só leitura,
// sem ações: a troca de páginas é do Alpine e a página inteira recarrega ao fim de cada volta (pega as
// mudanças e mantém a sessão viva). A permissão (só CITEC) é conferida na rota.
class ApresentacaoQuadro extends Component
{
    #[Locked]
    public Quadro $quadro;

    public function render(): View
    {
        return view('livewire.apresentacao-quadro', [
            'projetos' => $this->quadro->projetos()->naApresentacao()->get(),
            'numeros' => $this->quadro->numerosDaApresentacao(),
        ])->layout('layouts.apresentacao')->title("Apresentação {$this->quadro}");
    }
}
