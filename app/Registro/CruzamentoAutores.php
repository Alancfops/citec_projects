<?php

namespace App\Registro;

use App\Planilhas\ColunasProjeto;

// Quem do formulário de registro é dev do projeto: o dev casa com o autor quando todas as palavras do
// nome dele (no quadro costuma ser curto: "Ana") estão no nome do autor ("Ana Beatriz Lima"). Na
// dúvida (mais de um par possível), nada é trocado e sai um aviso.
class CruzamentoAutores
{
    /**
     * @param  list<string>  $devs  Dev(s) do projeto
     * @param  list<array{nome: string, qualificacao: ?string}>  $autores
     * @return array{autores: list<array{nome: string, qualificacao: ?string, dev: bool}>, trocas: array<string, string>, avisos: list<string>}
     */
    public function cruzar(array $devs, array $autores): array
    {
        $palavrasAutor = array_map(fn ($autor) => $this->palavras($autor['nome']), $autores);
        $casamentos = [];      // dev => índices dos autores
        $devsPorAutor = [];    // índice do autor => quantos devs casaram
        foreach ($devs as $posicao => $dev) {
            $palavras = $this->palavras($dev);
            $casamentos[$posicao] = $palavras === [] ? [] : array_keys(array_filter($palavrasAutor, fn ($doAutor) => array_diff($palavras, $doAutor) === []));
            foreach ($casamentos[$posicao] as $indice) {
                $devsPorAutor[$indice] = ($devsPorAutor[$indice] ?? 0) + 1;
            }
        }

        $resultado = array_map(fn ($autor) => [...$autor, 'dev' => false], $autores);
        $trocas = [];
        $avisos = [];
        foreach ($casamentos as $posicao => $indices) {
            if ($indices === []) {
                continue;
            }
            if (count($indices) > 1 || $devsPorAutor[$indices[0]] > 1) {
                $avisos[] = "Não deu para saber qual autor é {$devs[$posicao]}.";

                continue;
            }
            $resultado[$indices[0]]['dev'] = true;
            if ($autores[$indices[0]]['nome'] !== $devs[$posicao]) {
                $trocas[$devs[$posicao]] = $autores[$indices[0]]['nome'];
            }
        }

        return ['autores' => $resultado, 'trocas' => $trocas, 'avisos' => $avisos];
    }

    private function palavras(string $nome): array
    {
        return array_values(array_unique(array_filter(explode(' ', preg_replace('/[^a-z0-9 ]/', '', ColunasProjeto::normalizar($nome))))));
    }
}
