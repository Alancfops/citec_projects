<?php

namespace Database\Seeders;

use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Dados fictícios a mais para quem clona o repositório testar o sistema com o quadro cheio: um
// semestre antigo, projetos em todas as etapas (inclusive "em revisão"), observações e transferências.
// Só no `make install`/`make db-setup` (DatabaseSeeder), nunca nos testes, que usam só os
// DadosExemploSeeder. Idempotente: projeto com o mesmo nome no semestre não é criado de novo.
class DadosDemonstracaoSeeder extends Seeder
{
    // 'etapa' = etapa atual (as anteriores concluídas; ausente = todas pendentes, 'concluido' = todas
    // concluídas); 'revisao' = a etapa atual está em revisão; 'transferido_de' = semestre de origem.
    public const PROJETOS = [
        '2025.2' => [
            ['nome' => 'Portal de estágios da Saúde', 'professor_cliente' => 'Juliana Prado', 'curso_setor_solicitante' => 'Enfermagem', 'finalidade' => 'uso_interno', 'devs_responsaveis' => ['Lucas Pereira', 'Bia Rocha'], 'etapa' => 'concluido'],
            ['nome' => 'App de monitoria acadêmica', 'professor_cliente' => 'Rodrigo Alves', 'curso_setor_solicitante' => 'Pedagogia', 'finalidade' => 'tcc', 'aluno_solicitante' => 'Fernanda Lima', 'devs_responsaveis' => ['Marina Costa'], 'etapa' => 'concluido'],
            ['nome' => 'Jogo educativo de anatomia', 'professor_cliente' => 'Paulo Henrique', 'curso_setor_solicitante' => 'Medicina', 'finalidade' => 'pos_graduacao', 'devs_responsaveis' => ['João Lima'], 'etapa' => 'desenvolvimento', 'nao_finalizado' => true,
                'observacao' => 'Pausado: o cliente pediu para retomar quando houver bolsista de design.'],
        ],
        '2026.1' => [
            ['nome' => 'Chatbot de matrícula', 'professor_cliente' => 'Secretaria Acadêmica', 'curso_setor_solicitante' => 'Secretaria', 'finalidade' => 'uso_interno', 'devs_responsaveis' => ['Pedro Alves'], 'etapa' => 'concluido'],
        ],
        '2026.2' => [
            ['nome' => 'Telemonitoramento de gestantes', 'professor_cliente' => 'Luciana Melo', 'curso_setor_solicitante' => 'Enfermagem', 'finalidade' => 'mestrado', 'orientador' => 'Luciana Melo', 'devs_responsaveis' => ['Ana Souza', 'Pedro Alves'], 'etapa' => 'design',
                'observacao' => 'Protótipo no Figma em revisão com a orientadora; reunião toda quinta.'],
            ['nome' => 'Plataforma de extensão comunitária', 'professor_cliente' => 'Pró-reitoria de Extensão', 'curso_setor_solicitante' => 'Extensão', 'finalidade' => 'uso_interno', 'devs_responsaveis' => ['Carla Mendes'], 'etapa' => 'design', 'revisao' => true],
            ['nome' => 'Dashboard de evasão escolar', 'professor_cliente' => 'Wagner', 'curso_setor_solicitante' => 'Sistemas de Informação', 'finalidade' => 'tcc', 'aluno_solicitante' => 'Beatriz Nunes', 'devs_responsaveis' => ['João Lima'], 'etapa' => 'desenvolvimento', 'revisao' => true],
            ['nome' => 'Prontuário odontológico digital', 'professor_cliente' => 'Henrique', 'curso_setor_solicitante' => 'Odontologia', 'finalidade' => 'pos_graduacao', 'devs_responsaveis' => ['Bia Rocha', 'Marina Costa'], 'etapa' => 'validacao',
                'observacao' => 'Testes com 3 turmas da clínica escola em outubro.'],
            ['nome' => 'Agenda da clínica de fisioterapia', 'professor_cliente' => 'Erika', 'curso_setor_solicitante' => 'Fisioterapia', 'finalidade' => 'uso_interno', 'devs_responsaveis' => ['Lucas Pereira'], 'etapa' => 'validacao', 'revisao' => true],
            ['nome' => 'Mapa de acessibilidade do campus', 'professor_cliente' => 'Tacy', 'curso_setor_solicitante' => 'Arquitetura', 'finalidade' => 'tcc', 'aluno_solicitante' => 'Igor Santos', 'devs_responsaveis' => ['Rafa Torres'], 'etapa' => 'validacao', 'transferido_de' => '2026.1'],
            ['nome' => 'Quiz de farmacologia', 'professor_cliente' => 'Renata Dias', 'curso_setor_solicitante' => 'Farmácia', 'finalidade' => 'outro', 'finalidade_outro' => 'Projeto de monitoria', 'etapa' => 'requisitos'],
            ['nome' => 'Site do laboratório de inovação', 'professor_cliente' => 'CITEC', 'curso_setor_solicitante' => 'CITEC', 'finalidade' => 'uso_interno', 'devs_responsaveis' => ['Ana Souza'], 'etapa' => 'concluido'],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::PROJETOS as $semestre => $projetos) {
                $quadro = Quadro::firstOrCreate(['semestre' => $semestre]);
                $existentes = $quadro->projetos()->pluck('nome')->all();

                foreach ($projetos as $dados) {
                    if (! in_array($dados['nome'], $existentes, true)) {
                        $this->criar($quadro, $dados);
                    }
                }
            }
        });
    }

    private function criar(Quadro $quadro, array $dados): void
    {
        $projeto = new Projeto(collect($dados)->only((new Projeto)->getFillable())->all());
        if (isset($dados['transferido_de'])) {
            $projeto->quadro_origem_id = Quadro::where('semestre', $dados['transferido_de'])->value('id');
        }
        $quadro->projetos()->save($projeto);

        if (isset($dados['etapa'])) {
            $projeto->moverPara($dados['etapa'] === 'concluido' ? null : $dados['etapa']);
        }
        if ($dados['revisao'] ?? false) {
            Etapa::where('projeto_id', $projeto->id)->where('nome', $dados['etapa'])->first()->update(['estado' => 'em_revisao']);
        }
        if (isset($dados['observacao'])) {
            $projeto->adicionarRecado($dados['observacao']);
        }
        if ($dados['nao_finalizado'] ?? false) {
            $projeto->refresh()->definirNaoFinalizado(true);
            $projeto->save();
        }
    }
}
