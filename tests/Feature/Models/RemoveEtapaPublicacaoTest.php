<?php

namespace Tests\Feature\Models;

use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Migração de 14/12/2026: a etapa Publicação sai do fluxo (fica Requisitos → Prototipagem → Desenvolvimento →
// Validação). Nenhum status piora: quem só faltava a Publicação conclui, "Não finalizado" continua.
class RemoveEtapaPublicacaoTest extends TestCase
{
    private const MIGRACAO = 'migrations/2026_12_14_130000_remove_etapa_publicacao.php';

    private function migracao(): object
    {
        return require database_path(self::MIGRACAO);
    }

    // Projeto com os estados dados (nome => estado, incluindo a publicação) e o status dado, gravados direto no banco
    // como estavam antes da migração.
    private function projetoAntigo(string $nome, array $estados, string $status): Projeto
    {
        $projeto = $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => $nome]);
        DB::table('etapas')->insertOrIgnore(['projeto_id' => $projeto->id, 'nome' => 'publicacao', 'estado' => 'pendente']);
        foreach ($estados as $etapa => $estado) {
            DB::table('etapas')->where('projeto_id', $projeto->id)->where('nome', $etapa)->update(['estado' => $estado]);
        }
        DB::table('projetos')->where('id', $projeto->id)->update(['status' => $status]);

        return $projeto;
    }

    private function estados(Projeto $projeto): array
    {
        return DB::table('etapas')->where('projeto_id', $projeto->id)->orderBy('id')->pluck('estado', 'nome')->all();
    }

    private function contaPersonalizada(string $email, array $permissoes): Usuario
    {
        $conta = new Usuario(['nome' => $email, 'email' => $email, 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => $permissoes]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();

        return $conta;
    }

    public function test_apaga_a_etapa_e_conclui_quem_so_faltava_a_publicacao(): void
    {
        $migracao = $this->migracao();
        $migracao->down(); // volta ao fluxo de 5 etapas
        $quatro = ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'concluida', 'validacao' => 'concluida'];
        $naPublicacao = $this->projetoAntigo('Na publicação', [...$quatro, 'publicacao' => 'em_revisao'], 'em_andamento');
        $concluido = $this->projetoAntigo('Já concluído', [...$quatro, 'publicacao' => 'concluida'], 'concluido');
        $naoFinalizado = $this->projetoAntigo('Pausado', [...$quatro, 'publicacao' => 'pendente'], 'nao_finalizado');
        $noMeio = $this->projetoAntigo('No meio', ['requisitos' => 'concluida', 'design' => 'em_andamento'], 'em_andamento');
        $novo = $this->projetoAntigo('Novo', [], 'nao_iniciado');

        $migracao->up();

        $this->assertSame(0, DB::table('etapas')->where('nome', 'publicacao')->count());
        $this->assertSame('concluido', $naPublicacao->fresh()->status);
        $this->assertSame('concluido', $concluido->fresh()->status);
        $this->assertSame('nao_finalizado', $naoFinalizado->fresh()->status);
        $this->assertSame('em_andamento', $noMeio->fresh()->status);
        $this->assertSame('nao_iniciado', $novo->fresh()->status);
        $this->assertSame($quatro, $this->estados($naPublicacao));
    }

    // Planilha importada podia deixar só a Publicação mexida: o projeto continua em andamento (como um projeto
    // importado só com o status "Em andamento"), em vez de voltar a "Não iniciado".
    public function test_so_com_a_publicacao_mexida_continua_em_andamento(): void
    {
        $migracao = $this->migracao();
        $migracao->down();
        $projeto = $this->projetoAntigo('Só publicação', ['publicacao' => 'em_andamento'], 'em_andamento');

        $migracao->up();

        $this->assertSame('em_andamento', $projeto->fresh()->status);
        $this->assertSame(['requisitos' => 'em_andamento', 'design' => 'pendente', 'desenvolvimento' => 'pendente', 'validacao' => 'pendente'],
            $this->estados($projeto));
    }

    // Só se recalcula quem a saída da Publicação pode mudar: um status já fora de sincronia com as etapas
    // (dado antigo) não é mexido pela migração.
    public function test_nao_recalcula_projeto_que_a_publicacao_nao_afeta(): void
    {
        $migracao = $this->migracao();
        $migracao->down();
        $antigo = $this->projetoAntigo('Status antigo', [], 'em_andamento'); // tudo pendente, mas "em andamento"

        $migracao->up();

        $this->assertSame('em_andamento', $antigo->fresh()->status);
    }

    public function test_nenhum_projeto_dos_dados_de_exemplo_muda_de_status(): void
    {
        $migracao = $this->migracao();
        $migracao->down();
        $antes = DB::table('projetos')->pluck('status', 'id')->all();

        $migracao->up();

        $this->assertSame($antes, DB::table('projetos')->pluck('status', 'id')->all());
    }

    public function test_permissao_da_publicacao_sai_das_contas_personalizadas(): void
    {
        $migracao = $this->migracao();
        $migracao->down();
        $so = $this->contaPersonalizada('so.publica@parceiro.com.br', ['ver_quadro', 'mudar_etapas', 'etapa_publicacao', 'anexos']);
        $duas = $this->contaPersonalizada('duas@parceiro.com.br', ['ver_quadro', 'mudar_etapas', 'etapa_validacao', 'etapa_publicacao']);
        $sem = $this->contaPersonalizada('sem@parceiro.com.br', ['ver_quadro', 'observacoes']);

        $migracao->up();

        $this->assertSame(['ver_quadro', 'anexos'], $so->fresh()->permissoes, 'sem etapa nenhuma, perde também o Mudar etapas');
        $this->assertSame(['ver_quadro', 'mudar_etapas', 'etapa_validacao'], $duas->fresh()->permissoes);
        $this->assertSame(['ver_quadro', 'observacoes'], $sem->fresh()->permissoes);
    }

    public function test_down_recria_a_etapa_concluida_so_nos_projetos_concluidos(): void
    {
        $this->migracao()->down();

        $publicacoes = DB::table('etapas')->join('projetos', 'projetos.id', '=', 'etapas.projeto_id')
            ->where('etapas.nome', 'publicacao')->pluck('etapas.estado', 'projetos.status');
        $this->assertSame(DB::table('projetos')->count(), DB::table('etapas')->where('nome', 'publicacao')->count());
        $this->assertSame('concluida', $publicacoes['concluido']);
        $this->assertSame('pendente', $publicacoes['em_andamento']);

        $this->migracao()->up();
        $this->assertSame(0, DB::table('etapas')->where('nome', 'publicacao')->count());
    }

    public function test_banco_recusa_a_etapa_publicacao(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');

        DB::table('etapas')->where('projeto_id', $projeto->id)->where('nome', 'publicacao')->delete();

        $this->expectException(QueryException::class);
        DB::table('etapas')->insert(['projeto_id' => $projeto->id, 'nome' => 'publicacao', 'estado' => 'pendente']);
    }
}
