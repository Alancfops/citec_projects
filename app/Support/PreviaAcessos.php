<?php

namespace App\Support;

// Perfis e permissões da prévia de 27/10/2026: o catálogo de permissões e os perfis prontos combinados com
// o usuário. As contas já estão no banco (App\Models\Usuario, desde 03/11/2026) e guardam o id do perfil
// daqui; quando as permissões passarem a valer de verdade, perfis e permissões vão para o banco também.
class PreviaAcessos
{
    public const AREAS = [
        'gerenciador' => 'Gerenciador',
        'registro' => 'Registro de software',
        'gerais' => 'Nas duas áreas',
        'administracao' => 'Administração',
    ];

    // chave => [rótulo, área, permissão de que depende (ou null)]. Não dá para mexer no que não se vê.
    public const PERMISSOES = [
        'ver_quadro' => ['Ver o quadro de projetos', 'gerenciador', null],
        'mudar_etapas' => ['Mudar etapas dos projetos', 'gerenciador', 'ver_quadro'],
        'importar' => ['Importar projetos', 'gerenciador', 'ver_quadro'],
        'exportar' => ['Exportar projetos', 'gerenciador', 'ver_quadro'],
        'editar_projetos' => ['Criar e editar projetos', 'gerenciador', 'ver_quadro'],
        'excluir_projetos' => ['Excluir projetos', 'gerenciador', 'editar_projetos'],
        'transferir_projetos' => ['Transferir projetos de semestre', 'gerenciador', 'editar_projetos'],
        'semestres' => ['Criar e excluir semestres', 'gerenciador', 'ver_quadro'],
        'ver_registro' => ['Ver o registro', 'registro', null],
        'mudar_etapas_registro' => ['Mudar etapas do registro', 'registro', 'ver_registro'],
        'exportar_registro' => ['Exportar o registro', 'registro', 'ver_registro'],
        'observacoes' => ['Escrever observações', 'gerais', null],
        'anexos' => ['Anexar arquivos', 'gerais', null],
        'usuarios' => ['Gerenciar usuários e perfis', 'administracao', null],
    ];

    // Quem não se encaixa nos perfis: as permissões ficam no próprio usuário, ligadas uma a uma.
    public const PERSONALIZADO = 'personalizado';

    public const CORES = ['azul' => 'Azul', 'verde' => 'Verde', 'laranja' => 'Laranja', 'amarelo' => 'Amarelo', 'roxo' => 'Roxo', 'cinza' => 'Cinza'];

    // Perfis ligados a projetos (aluno desenvolvedor e professora cliente): a pessoa vai ver só os
    // projetos ligados a ela, o que ainda não existe. Não se editam nem se duplicam, para ninguém ganhar
    // acesso ao quadro antes disso.
    public const ESCOPO_PROJETOS = 'Vê só os projetos ligados a ele (em breve).';

    public static function perfis(): array
    {
        $gerais = ['observacoes', 'anexos'];

        return [
            ['id' => 'citec', 'nome' => 'CITEC', 'cor' => 'azul', 'travado' => true, 'permissoes' => array_keys(self::PERMISSOES)],
            ['id' => 'professora', 'nome' => 'Professora de TCC', 'cor' => 'amarelo', 'travado' => false,
                'permissoes' => ['ver_quadro', 'mudar_etapas', 'importar', 'exportar', ...$gerais]],
            ['id' => 'design', 'nome' => 'Equipe de design', 'cor' => 'verde', 'travado' => false,
                'permissoes' => ['ver_quadro', 'mudar_etapas', ...$gerais]],
            ['id' => 'registro', 'nome' => 'Equipe de registro', 'cor' => 'laranja', 'travado' => false,
                'permissoes' => ['ver_registro', 'mudar_etapas_registro', ...$gerais]],
            ['id' => 'desenvolvedor', 'nome' => 'Desenvolvedor', 'cor' => 'roxo', 'travado' => false, 'escopo' => self::ESCOPO_PROJETOS,
                'permissoes' => $gerais],
            ['id' => 'cliente', 'nome' => 'Cliente', 'cor' => 'cinza', 'travado' => false, 'escopo' => self::ESCOPO_PROJETOS,
                'permissoes' => ['observacoes']],
        ];
    }

    // Marcou uma permissão: entra também a que ela depende. Desmarcou: saem as que dependem dela.
    public static function ajustarDependencias(array $antes, array $agora): array
    {
        $agora = array_values(array_intersect(array_keys(self::PERMISSOES), $agora));
        foreach (array_diff($antes, $agora) as $removida) {
            $agora = array_diff($agora, self::dependentes($removida));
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
