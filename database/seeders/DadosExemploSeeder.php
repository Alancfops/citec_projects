<?php

namespace Database\Seeders;

use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Os mesmos dados no `make db-setup` e em cada teste (tests/TestCase.php). Idempotente: rodar de novo
// não duplica. O status vem pronto e as etapas nascem coerentes com ele (Etapa::estadosIniciais).
class DadosExemploSeeder extends Seeder
{
    public const PROJETOS = [
        '2026.1' => [
            ['nome' => 'AgilPlack', 'curso_setor_solicitante' => 'MPPS', 'finalidade' => 'mestrado', 'status' => 'concluido', 'devs_responsaveis' => ['Lucas Pereira']],
            ['nome' => 'Prof. I.A.', 'curso_setor_solicitante' => 'Interno', 'finalidade' => 'uso_interno', 'status' => 'concluido'],
            ['nome' => 'Dea+', 'status' => 'nao_finalizado'],
            ['nome' => 'Nosso Lar', 'curso_setor_solicitante' => 'Externo', 'finalidade' => 'outro', 'finalidade_outro' => 'Projeto de extensão', 'status' => 'concluido', 'devs_responsaveis' => ['Marina Costa']],
        ],
        '2026.2' => [
            ['nome' => 'Badges p/ alunos Odont.', 'professor_cliente' => 'Henrique', 'curso_setor_solicitante' => 'Odontologia', 'finalidade' => 'tcc'],
            ['nome' => 'Desenv. de um pacote p/ visualização da distribuição anatômica de lesões por acidente em R', 'professor_cliente' => 'Marcelo Reis', 'curso_setor_solicitante' => 'Odontologia', 'finalidade' => 'pos_graduacao', 'orientador' => 'Marcelo Reis', 'status' => 'em_andamento', 'devs_responsaveis' => ['Ana Souza']],
            ['nome' => 'S/N', 'professor_cliente' => 'Audenir', 'curso_setor_solicitante' => 'Medicina'],
            ['nome' => 'Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)', 'professor_cliente' => 'Tacy', 'aluno_solicitante' => 'Carlos Silva', 'curso_setor_solicitante' => 'Sistemas de Informação', 'finalidade' => 'tcc', 'orientador' => 'Tacy', 'status' => 'em_andamento', 'devs_responsaveis' => ['João Lima', 'Rafa Torres']],
            ['nome' => 'Mapeamento inteligente de criminalidade em Maceió', 'professor_cliente' => 'Wagner', 'curso_setor_solicitante' => 'Sistemas de Informação', 'finalidade' => 'tcc'],
            ['nome' => 'Conectanutri: comunicação e nutrição em ambientes digitais baseados em evidência', 'professor_cliente' => 'Amanda Maria', 'curso_setor_solicitante' => 'Nutrição', 'finalidade' => 'tcc', 'status' => 'em_andamento', 'devs_responsaveis' => ['Carla Mendes']],
            ['nome' => 'Frontend acessível p/ mulheres: formação técnica com WCAG', 'professor_cliente' => 'Tacy', 'curso_setor_solicitante' => 'Sistemas de Informação', 'finalidade' => 'tcc', 'status' => 'concluido', 'devs_responsaveis' => ['Rafa Torres']],
            ['nome' => 'Cosmoquinho – educação e saúde p/ todos', 'professor_cliente' => 'Ana Carolina', 'curso_setor_solicitante' => 'Medicina'],
            ['nome' => 'Biomedcells 2.0', 'professor_cliente' => 'Interno', 'curso_setor_solicitante' => 'Biomedicina', 'finalidade' => 'uso_interno', 'status' => 'em_andamento', 'devs_responsaveis' => ['Pedro Alves']],
            ['nome' => 'Sist. Gestor', 'professor_cliente' => 'ProAG', 'curso_setor_solicitante' => 'ProAG', 'finalidade' => 'uso_interno', 'status' => 'nao_finalizado'],
            ['nome' => 'Identifica foto', 'professor_cliente' => 'Marketing', 'curso_setor_solicitante' => 'Marketing', 'finalidade' => 'uso_interno', 'status' => 'concluido', 'devs_responsaveis' => ['Bia Rocha']],
            ['nome' => 'Software p/ avaliação funcional do idoso: Sênior Teste Funcional', 'professor_cliente' => 'Erika', 'curso_setor_solicitante' => 'Fisioterapia', 'finalidade' => 'tcc'],
        ],
    ];

    // Contas de exemplo, todas com a senha Usuario::SENHA_EXEMPLO e já trocada. Só as externas entram com
    // ela: a da CITEC (citec@cesmac.edu.br, a que os testes usam por padrão em tests/TestCase.php) e a do
    // parceiro. As acadêmicas entram pelo SSO (login_cesmac) ou, no ambiente local, pelo "Entrar como".
    public const USUARIOS = [
        ['nome' => 'Equipe CITEC', 'email' => 'citec@cesmac.edu.br', 'perfil' => 'citec'],
        ['nome' => 'Ana Souza', 'email' => 'ana.souza@cesmac.edu.br', 'login_cesmac' => 'ana.souza', 'perfil' => 'professora'],
        ['nome' => 'Lucas Pereira', 'email' => 'lucas.pereira@cesmac.edu.br', 'login_cesmac' => 'lucas.pereira', 'perfil' => 'design'],
        ['nome' => 'Júlia Ramos', 'email' => 'julia.ramos@cesmac.edu.br', 'login_cesmac' => 'julia.ramos', 'perfil' => 'design'],
        ['nome' => 'Marina Costa', 'email' => 'marina.costa@cesmac.edu.br', 'login_cesmac' => 'marina.costa', 'perfil' => 'registro'],
        ['nome' => 'Pedro Nunes', 'email' => 'pedro.nunes@cesmac.edu.br', 'login_cesmac' => 'pedro.nunes', 'perfil' => 'design', 'ativo' => false],
        ['nome' => 'Parceiro Exemplo', 'email' => 'contato@parceiro.com.br', 'perfil' => 'professora'],
    ];

    public function run(): void
    {
        foreach (self::USUARIOS as $dados) {
            $usuario = Usuario::porEmail($dados['email']) ?? new Usuario;
            if (! $usuario->exists) {
                $usuario->fill($dados)->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
            }
        }

        DB::transaction(function () {
            foreach (self::PROJETOS as $semestre => $projetos) {
                $quadro = Quadro::firstOrCreate(['semestre' => $semestre]);
                $existentes = $quadro->projetos()->pluck('nome')->all();

                foreach ($projetos as $atributos) {
                    if (in_array($atributos['nome'], $existentes, true)) {
                        continue;
                    }
                    $projeto = new Projeto($atributos);
                    $projeto->status = $atributos['status'] ?? 'nao_iniciado';
                    $quadro->projetos()->save($projeto);
                }
            }
        });
    }
}
