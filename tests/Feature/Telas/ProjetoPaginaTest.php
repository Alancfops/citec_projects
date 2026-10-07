<?php

namespace Tests\Feature\Telas;

use Tests\TestCase;

// A página própria do projeto saiu (era redundante com a janela). O endereço antigo continua valendo:
// leva ao quadro do semestre do projeto com a janela dele aberta.
class ProjetoPaginaTest extends TestCase
{
    public function test_link_antigo_do_projeto_abre_a_janela_no_quadro_do_semestre_dele(): void
    {
        $projeto = $this->projetoChamado('AgilPlack'); // 2026.1
        $this->get('/projetos/'.$projeto->id)
            ->assertRedirect(route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]));
    }

    public function test_projeto_inexistente_responde_404(): void
    {
        $this->get('/projetos/999')->assertNotFound();
    }
}
