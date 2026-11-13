<?php

namespace Tests\Feature;

use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    public function test_dados_de_exemplo_criam_quadros_e_projetos_e_podem_rodar_de_novo_sem_duplicar(): void
    {
        $this->apagarTudo();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['2026.2', '2026.1', '2025.2'], Quadro::recentesPrimeiro()->pluck('semestre')->all());
        $this->assertSame(16 + 12, Projeto::count());
        $inclusao = Projeto::where('nome', 'like', 'Inclusão digital%')->sole();
        $this->assertSame(['João Lima', 'Rafa Torres'], $inclusao->devs_responsaveis);
        $this->assertSame('em_andamento', $inclusao->status);
        $this->assertSame(['em_andamento', 'pendente'], $inclusao->etapas->pluck('estado')->unique()->values()->all());

        // Demonstração: etapas variadas, revisão, transferência e não finalizado.
        $dashboard = Projeto::where('nome', 'Dashboard de evasão escolar')->sole();
        $this->assertSame(['concluida', 'concluida', 'em_revisao', 'pendente', 'pendente'], $dashboard->etapas->pluck('estado')->all());
        $this->assertSame('em_andamento', $dashboard->status);
        $mapa = Projeto::where('nome', 'Mapa de acessibilidade do campus')->sole();
        $this->assertSame(['2026.2', '2026.1'], [$mapa->quadro->semestre, $mapa->quadroOrigem->semestre]);
        $this->assertSame('nao_finalizado', Projeto::where('nome', 'Jogo educativo de anatomia')->value('status'));
    }

    // Fora da CITEC a pessoa só entra pelo SSO: as contas de exemplo já têm o usuário CESMAC.
    public function test_contas_de_exemplo_fora_da_citec_tem_usuario_cesmac(): void
    {
        $this->assertSame([], Usuario::where('perfil', '<>', 'citec')->whereNull('usuario_cesmac')->whereNull('matricula')->pluck('email')->all());
        $this->assertSame('ana.souza', Usuario::porEmail('ana.souza@cesmac.edu.br')->usuario_cesmac);
        $this->assertNull(Usuario::porEmail('citec@cesmac.edu.br')->usuario_cesmac);
    }

    public function test_seeder_nao_mexe_no_banco_em_producao(): void
    {
        $this->apagarTudo();
        $this->app['env'] = 'production';
        $this->app->make(DatabaseSeeder::class)->run(); // direto: o db:seed pediria confirmação em produção
        $this->app['env'] = 'testing';

        $this->assertSame(0, Quadro::count());
    }
}
