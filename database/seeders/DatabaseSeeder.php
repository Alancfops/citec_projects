<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Dados de exemplo para o quadro não abrir vazio em desenvolvimento. Nunca roda em produção.
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call(DadosExemploSeeder::class);
    }
}
