<?php

namespace App\Registro;

// O que saiu do formulário de registro: os dados do software, os autores (só nome e qualificação),
// avisos de campos ilegíveis e o erro que impede usar o arquivo.
class FormularioLido
{
    /**
     * @param  array<string, ?string>  $dados  chaves de LeitorFormulario::TITULOS; datas em Y-m-d
     * @param  list<array{nome: string, qualificacao: ?string}>  $autores
     * @param  list<string>  $avisos
     */
    public function __construct(
        public array $dados = [],
        public array $autores = [],
        public array $avisos = [],
        public ?string $erroGeral = null,
    ) {}
}
