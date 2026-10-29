<?php

namespace App\Support;

// Dados da prévia de usuários e permissões (27/10/2026): o catálogo de permissões, os perfis prontos
// combinados com o usuário e usuários de exemplo. Nada disso está no banco ainda; quando o controle de
// acesso existir de verdade (serviço próprio ou dentro do app, ainda em discussão), sai daqui.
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

    public const CORES = ['azul' => 'Azul', 'verde' => 'Verde', 'laranja' => 'Laranja', 'amarelo' => 'Amarelo', 'cinza' => 'Cinza'];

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
        ];
    }

    public static function usuarios(): array
    {
        return [
            ['usuario' => 'citec', 'nome' => 'Equipe CITEC', 'email' => 'citec@cesmac.edu.br', 'perfil' => 'citec', 'ativo' => true, 'acesso' => 'Agora'],
            ['usuario' => 'ana.souza', 'nome' => 'Ana Souza', 'email' => 'ana.souza@cesmac.edu.br', 'perfil' => 'professora', 'ativo' => true, 'acesso' => 'Ontem'],
            ['usuario' => 'lucas', 'nome' => 'Lucas Pereira', 'email' => 'lucas.pereira@cesmac.edu.br', 'perfil' => 'design', 'ativo' => true, 'acesso' => '24/10'],
            ['usuario' => 'julia', 'nome' => 'Júlia Ramos', 'email' => 'julia.ramos@cesmac.edu.br', 'perfil' => 'design', 'ativo' => true, 'acesso' => '20/10'],
            ['usuario' => 'marina', 'nome' => 'Marina Costa', 'email' => 'marina.costa@cesmac.edu.br', 'perfil' => 'registro', 'ativo' => true, 'acesso' => 'Hoje'],
            ['usuario' => 'pedro', 'nome' => 'Pedro Nunes', 'email' => 'pedro.nunes@cesmac.edu.br', 'perfil' => 'design', 'ativo' => false, 'acesso' => '02/08'],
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
