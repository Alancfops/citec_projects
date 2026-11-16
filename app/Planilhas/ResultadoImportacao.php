<?php

namespace App\Planilhas;

// Prévia da importação: o que entra, o que ganha alunos, o que já existe e o que tem erro (com o número da linha na planilha).
class ResultadoImportacao
{
    /**
     * @param  list<array{linha: int, linhas: list<int>, atributos: array, etapas: array<string, string>, nao_finalizado: bool}>  $novos
     * @param  list<array{linha: int, nome: string}>  $existentes
     * @param  list<array{linhas: list<int>, id: int, nome: string, devs: list<string>}>  $atualizados  projetos existentes que ganham alunos
     * @param  list<array{linha: int, mensagens: list<string>}>  $erros
     * @param  list<string>  $errosGerais
     * @param  list<string>  $colunasIgnoradas  títulos que não correspondem a nenhum campo (ex.: Contato)
     * @param  list<array{titulo: string, campo: string}>  $colunasLidas  colunas importadas, na ordem da planilha
     */
    public function __construct(
        public array $novos = [],
        public array $existentes = [],
        public array $atualizados = [],
        public array $erros = [],
        public array $errosGerais = [],
        public array $colunasIgnoradas = [],
        public array $colunasLidas = [],
    ) {}
}
