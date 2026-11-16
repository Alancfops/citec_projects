<?php

namespace Tests\Feature\Models;

use App\Models\Recado;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Tests\TestCase;

// Quem pode remover um recado: o próprio autor, e a equipe CITEC remove qualquer um.
class RecadoTest extends TestCase
{
    public function test_autor_remove_o_proprio_e_a_citec_remove_qualquer_um(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $daAna = $this->projetoChamado('S/N')->adicionarRecado('Protótipo enviado.', $ana);

        $this->assertTrue($daAna->podeSerRemovidoPor($ana));
        $this->assertTrue($daAna->podeSerRemovidoPor(Usuario::porEmail('citec@cesmac.edu.br')));
        $this->assertFalse($daAna->podeSerRemovidoPor(Usuario::porEmail('lucas.pereira@cesmac.edu.br')));
    }

    public function test_recado_sem_conta_so_a_citec_remove(): void
    {
        $antigo = $this->projetoChamado('S/N')->adicionarRecado('Da planilha.');

        $this->assertSame([Recado::EQUIPE_PADRAO, Recado::AUTOR_PADRAO, null], [$antigo->equipe, $antigo->autor, $antigo->usuario_id]);
        $this->assertFalse($antigo->podeSerRemovidoPor(Usuario::porEmail('ana.souza@cesmac.edu.br')));
        $this->assertTrue($antigo->podeSerRemovidoPor(Usuario::porEmail('citec@cesmac.edu.br')));
    }

    public function test_recado_com_conta_leva_o_perfil_e_o_nome(): void
    {
        $lucas = Usuario::porEmail('lucas.pereira@cesmac.edu.br'); // Equipe de design
        $recado = $this->projetoChamado('S/N')->adicionarRecado('Telas prontas.', $lucas);

        $this->assertSame(['Equipe de design', 'Lucas Pereira', $lucas->id], [$recado->equipe, $recado->autor, $recado->usuario_id]);
    }

    public function test_conta_apagada_deixa_o_recado_com_o_nome_gravado(): void
    {
        $lucas = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $recado = $this->projetoChamado('S/N')->adicionarRecado('Telas prontas.', $lucas);
        $lucas->delete();

        $recado->refresh();
        $this->assertNull($recado->usuario_id);
        $this->assertSame('Lucas Pereira', $recado->autor);
    }

    public function test_visitante_externo_com_personalizado_aparece_como_visitante(): void
    {
        $visitante = new Usuario(['nome' => 'Empresa Parceira', 'email' => 'contato@empresa.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['ver_quadro', 'observacoes']]);
        $visitante->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $academico = new Usuario(['nome' => 'Aluno', 'login_cesmac' => 'aluno.x', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['observacoes']]);
        $academico->forceFill(['password' => null, 'trocar_senha' => false])->save();

        $this->assertSame('Visitante', $this->projetoChamado('S/N')->adicionarRecado('Oi', $visitante)->equipe);
        $this->assertSame('Personalizado', $this->projetoChamado('S/N')->adicionarRecado('Oi', $academico)->equipe);
        // Conta externa com perfil pronto (o parceiro de exemplo é Professora de TCC) mostra o perfil.
        $this->assertSame('Professora de TCC', $this->projetoChamado('S/N')->adicionarRecado('Oi', Usuario::porEmail('contato@parceiro.com.br'))->equipe);
    }

    public function test_cor_da_etiqueta_segue_o_perfil(): void
    {
        $projeto = $this->projetoChamado('S/N');
        $cor = fn (string $equipe) => $projeto->recados()->make(['equipe' => $equipe, 'autor' => 'X', 'texto' => 'Y'])->cor();

        $this->assertSame('azul', $cor('CITEC'));
        $this->assertSame('verde', $cor('Equipe de design'));
        $this->assertSame('amarelo', $cor('Professora de TCC'));
        $this->assertSame('cinza', $cor('Visitante'));
        $this->assertSame('cinza', $cor('Equipe que não existe mais'));
    }
}
