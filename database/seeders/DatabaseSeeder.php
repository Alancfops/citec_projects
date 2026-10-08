<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Dados de exemplo (os mesmos dos testes) mais os de demonstração, para quem clona o repositório
    // abrir o quadro cheio. Nunca roda em produção.
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call([DadosExemploSeeder::class, DadosDemonstracaoSeeder::class]);
    }
}
