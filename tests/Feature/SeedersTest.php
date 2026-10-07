<?php

namespace Tests\Feature;

use App\Models\Projeto;
use App\Models\Quadro;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    public function test_dados_de_exemplo_criam_quadros_e_projetos_e_podem_rodar_de_novo_sem_duplicar(): void
    {
        $this->apagarTudo();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['2026.2', '2026.1'], Quadro::recentesPrimeiro()->pluck('semestre')->all());
        $this->assertSame(16, Projeto::count());
        $inclusao = Projeto::where('nome', 'like', 'Inclusão digital%')->sole();
        $this->assertSame(['João Lima', 'Rafa Torres'], $inclusao->devs_responsaveis);
        $this->assertSame('em_andamento', $inclusao->status);
        $this->assertSame(['em_andamento', 'pendente'], $inclusao->etapas->pluck('estado')->unique()->values()->all());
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
