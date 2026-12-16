<?php

namespace App\Livewire\Concerns;

// Parte da janela do projeto (anexos, observações, etapas...) que recebe o Projeto travado (#[Locked]): a cada
// requisição depois da montagem (toda ação, envio de arquivo e evento), confere se a conta atual ainda enxerga
// o projeto (Projeto::visivelPara), além da permissão de cada ação. Desenvolvedor ou Cliente que perdeu o
// vínculo com a janela aberta recebe 403 sem mudar nada. Componente sem projeto (formulário de projeto novo)
// passa direto.
trait ConfereAcessoAoProjeto
{
    // Gancho do Livewire (hydrate + nome do trait): roda antes das atualizações de propriedades e das ações.
    public function hydrateConfereAcessoAoProjeto(): void
    {
        $usuario = auth()->user();
        abort_unless($usuario && ($this->projeto === null || $this->projeto->visivelPara($usuario)), 403);
    }
}
