<?php

namespace Tests\Feature\Models;

use App\Models\Recado;
use Tests\TestCase;

// Quem pode remover um recado: o próprio autor, e a equipe CITEC remove qualquer um.
class RecadoTest extends TestCase
{
    public function test_autor_remove_o_proprio_e_a_citec_remove_qualquer_um(): void
    {
        $projeto = $this->projetoChamado('S/N');
        $daAna = $projeto->recados()->create(['texto' => 'Protótipo enviado.', 'equipe' => 'Design', 'autor' => 'Ana Souza']);

        $this->assertTrue($daAna->podeSerRemovidoPor('Design', 'Ana Souza'));
        $this->assertTrue($daAna->podeSerRemovidoPor(Recado::EQUIPE_PADRAO, Recado::AUTOR_PADRAO));
        $this->assertTrue($daAna->podeSerRemovidoPor(Recado::EQUIPE_PADRAO, 'Rafael Lima'));
        $this->assertFalse($daAna->podeSerRemovidoPor('Design', 'Bruno Lima'));
        $this->assertFalse($daAna->podeSerRemovidoPor('TCC', 'Ana'));
    }
}
