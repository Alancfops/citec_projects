<?php

namespace App\Support;

use App\Models\Etapa;

// Perfis e permissões da prévia de 27/10/2026: o catálogo de permissões e os perfis prontos combinados com
// o usuário. As contas já estão no banco (App\Models\Usuario, desde 03/11/2026) e guardam o id do perfil
// daqui; quando as permissões passarem a valer de verdade, perfis e permissões vão para o banco também.
class PreviaAcessos
{
    public const AREAS = [
        'gerenciador' => 'Gerenciador',
        'gerais' => 'Observações e anexos',
        'administracao' => 'Administração', // sem permissões configuráveis desde 16/12/2026 (gerenciar usuários é só da CITEC)
    ];

    // chave => [rótulo, área, permissão de que depende (ou null)]. Não dá para mexer no que não se vê.
    public const PERMISSOES = [
        'ver_quadro' => ['Ver o quadro de projetos', 'gerenciador', null],
        'mudar_etapas' => ['Mudar etapas dos projetos', 'gerenciador', 'ver_quadro'],
        // Quais etapas (16/11/2026): cada equipe mexe só nas suas (ex.: design em Requisitos e Prototipagem).
        'etapa_requisitos' => ['Etapa '.Etapa::ROTULOS_NOME['requisitos'], 'gerenciador', 'mudar_etapas'],
        'etapa_design' => ['Etapa '.Etapa::ROTULOS_NOME['design'], 'gerenciador', 'mudar_etapas'],
        'etapa_desenvolvimento' => ['Etapa '.Etapa::ROTULOS_NOME['desenvolvimento'], 'gerenciador', 'mudar_etapas'],
        'etapa_validacao' => ['Etapa '.Etapa::ROTULOS_NOME['validacao'], 'gerenciador', 'mudar_etapas'],
        // Passar o projeto para Desenvolvimento (16/12/2026): só iniciar a etapa, de Pendente para Em andamento,
        // sem poder concluí-la, pô-la em revisão nem voltá-la (Usuario::podeMudarEtapaDe). É da Equipe de design.
        'iniciar_desenvolvimento' => ['Iniciar o '.Etapa::ROTULOS_NOME['desenvolvimento'].' (de Pendente para Em andamento)', 'gerenciador', 'mudar_etapas'],
        'importar' => ['Importar projetos', 'gerenciador', 'ver_quadro'],
        'exportar' => ['Exportar projetos', 'gerenciador', 'ver_quadro'],
        'editar_projetos' => ['Criar e editar projetos', 'gerenciador', 'ver_quadro'],
        'excluir_projetos' => ['Excluir projetos', 'gerenciador', 'editar_projetos'],
        'transferir_projetos' => ['Transferir projetos de semestre', 'gerenciador', 'editar_projetos'],
        'semestres' => ['Criar e excluir semestres', 'gerenciador', 'ver_quadro'],
        'observacoes' => ['Escrever observações', 'gerais', null],
        'anexos' => ['Anexar arquivos', 'gerais', null],
        // "Gerenciar usuários e perfis" saiu daqui em 16/12/2026: é só do perfil CITEC (Usuario::podeGerenciarUsuarios).
    ];

    // Permissão que é uma lista de itens: marcá-la sem nenhum item marca todos; desmarcar o último item a tira.
    // "iniciar_desenvolvimento" fica fora da lista: é um pedaço de uma etapa, não uma etapa inteira.
    public const LISTAS = ['mudar_etapas' => ['etapa_requisitos', 'etapa_design', 'etapa_desenvolvimento', 'etapa_validacao']];

    // Quem não se encaixa nos perfis: as permissões ficam no próprio usuário, ligadas uma a uma.
    public const PERSONALIZADO = 'personalizado';

    // Etapa => permissão de só iniciá-la (de Pendente para Em andamento) sem a permissão da etapa inteira.
    public const INICIAR_ETAPA = ['desenvolvimento' => 'iniciar_desenvolvimento'];

    public const CORES = ['azul' => 'Azul', 'verde' => 'Verde', 'laranja' => 'Laranja', 'amarelo' => 'Amarelo', 'roxo' => 'Roxo', 'cinza' => 'Cinza'];

    // Perfis ligados a projetos (aluno desenvolvedor e professora cliente): o quadro mostra só
    // os projetos que têm o login CESMAC da pessoa (Projeto::visiveisPara). Não se editam nem se duplicam:
    // uma cópia viraria um perfil comum, que vê todos os projetos.
    public const PERFIS_LIGADOS_A_PROJETOS = ['desenvolvedor', 'cliente'];

    public const ESCOPO_PROJETOS = 'Vê só os projetos com a matrícula ou o usuário CESMAC dele.';

    public static function perfis(): array
    {
        $gerais = ['observacoes', 'anexos'];
        $etapas = self::LISTAS['mudar_etapas'];

        return [
            ['id' => 'citec', 'nome' => 'CITEC', 'cor' => 'azul', 'travado' => true, 'permissoes' => array_keys(self::PERMISSOES)],
            // Alimenta o sistema (16/12/2026): cria, edita e exclui projetos; transferir e semestres ficam com a CITEC.
            ['id' => 'professora', 'nome' => 'Professora de TCC', 'cor' => 'amarelo', 'travado' => false,
                'permissoes' => ['ver_quadro', 'mudar_etapas', ...$etapas, 'importar', 'exportar', 'editar_projetos', 'excluir_projetos', ...$gerais]],
            ['id' => 'design', 'nome' => 'Equipe de design', 'cor' => 'verde', 'travado' => false,
                'permissoes' => ['ver_quadro', 'mudar_etapas', 'etapa_requisitos', 'etapa_design', 'iniciar_desenvolvimento', ...$gerais]],
            ['id' => 'desenvolvedor', 'nome' => 'Desenvolvedor', 'cor' => 'cinza', 'travado' => false, 'escopo' => self::ESCOPO_PROJETOS,
                'permissoes' => ['ver_quadro', ...$gerais]],
            ['id' => 'cliente', 'nome' => 'Cliente', 'cor' => 'cinza', 'travado' => false, 'escopo' => self::ESCOPO_PROJETOS,
                'permissoes' => ['ver_quadro', 'observacoes']],
        ];
    }

    // Perfis que a tela de Usuários pode dar a uma conta: todos menos o CITEC, que é de uma conta só (a do setor).
    public static function perfisAtribuiveis(): array
    {
        return array_values(array_filter(self::perfis(), fn (array $perfil) => $perfil['id'] !== 'citec'));
    }

    // Marcou uma permissão: entra também a que ela depende. Desmarcou: saem as que dependem dela.
    public static function ajustarDependencias(array $antes, array $agora): array
    {
        $agora = array_values(array_intersect(array_keys(self::PERMISSOES), $agora));
        foreach (array_diff($antes, $agora) as $removida) {
            $agora = array_diff($agora, self::dependentes($removida));
        }
        foreach (self::LISTAS as $pai => $itens) {
            if (! in_array($pai, $agora, true) || array_intersect($itens, $agora) !== []) {
                continue;
            }
            $agora = in_array($pai, $antes, true) ? array_diff($agora, [$pai]) : [...$agora, ...$itens];
        }
        foreach ($agora as $permissao) {
            for ($base = self::PERMISSOES[$permissao][2]; $base !== null; $base = self::PERMISSOES[$base][2]) {
                $agora[] = $base;
            }
        }

        return array_values(array_intersect(array_keys(self::PERMISSOES), $agora));
    }

    private static function dependentes(string $permissao): array
    {
        $diretas = array_keys(array_filter(self::PERMISSOES, fn ($dados) => $dados[2] === $permissao));

        return array_merge($diretas, ...array_map(self::dependentes(...), $diretas));
    }

    // [área => [rótulos]] só com as áreas que têm alguma permissão, na ordem do catálogo.
    public static function resumo(array $permissoes): array
    {
        $resumo = [];
        foreach (self::PERMISSOES as $chave => [$rotulo, $area]) {
            if (in_array($chave, $permissoes, true)) {
                $resumo[self::AREAS[$area]][] = $rotulo;
            }
        }

        return $resumo;
    }
}
