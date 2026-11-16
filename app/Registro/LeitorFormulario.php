<?php

namespace App\Registro;

use App\Planilhas\ColunasProjeto;
use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

// Lê o .docx do "Roteiro Registro de Software" do NIT: parágrafos "Rótulo: valor" (o valor pode seguir
// nos parágrafos de baixo, até o próximo rótulo) e a tabela de autores. Da tabela só saem nome e
// qualificação: CPF, e-mail e telefone não são lidos.
class LeitorFormulario
{
    public const TITULOS = [
        'nome_software' => 'Nome do software',
        'resumo' => 'Resumo',
        'campo_atuacao' => 'Campo de atuação',
        'tipo_programa' => 'Tipo de programa',
        'data_criacao' => 'Data da criação',
        'data_publicacao' => 'Data da publicação',
        'linguagem' => 'Linguagem',
        'hash' => 'Código hash',
        'versao_hash' => 'Versão do código hash',
    ];

    // [começo mínimo, rótulo inteiro] de cada campo, normalizados e sem o que fica entre parênteses. Com
    // dois-pontos, o que vem antes deles começa pelo começo mínimo e não é mais longo que o rótulo
    // inteiro; sem dois-pontos, só o rótulo inteiro vale. Nenhum é começo de outro, então a ordem não importa.
    private const ROTULOS = [
        'nome_software' => ['nome do software', 'nome do software'],
        'resumo' => ['resumo do que o software faz', 'resumo do que o software faz'],
        'campo_atuacao' => ['campo de atuacao', 'campo de atuacao do software'],
        'tipo_programa' => ['tipo de programa', 'tipo de programa'],
        'data_criacao' => ['data da criacao', 'data da criacao'],
        'data_publicacao' => ['data da publicacao', 'data da publicacao'],
        'linguagem' => ['linguagem de programacao', 'linguagem de programacao utilizada'],
        'hash' => ['codigo hash', 'codigo hash'],
        'versao_hash' => ['versao do codigo hash', 'versao do codigo hash'],
    ];

    // Encerram o campo atual sem guardar nada (o ":" não deixa colidir com os campos). "Autores" vale
    // escrito de qualquer jeito quando a tabela vem logo depois; senão, só "Autores" sozinho.
    private const AUTORES = ':autores';

    private const LINKS_DE_APOIO = ':links';

    // Dois-pontos fora dos parênteses: [tudo, antes, depois]. "(ver https://…)" não conta.
    private const DOIS_PONTOS = '/^((?:\([^)]*\)|[^:(])*):(.*)$/su';

    private const MAXIMO_CARACTERES = 5000;

    // Limite do document.xml descompactado: um .docx pequeno pode abrir em gigabytes.
    public const MAXIMO_XML_BYTES = 20 * 1024 * 1024;

    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const NAO_E_O_FORMULARIO = 'Esse arquivo não parece o formulário de registro do NIT.';

    public function ler(string $caminho): FormularioLido
    {
        $corpo = $this->corpo($caminho);
        if ($corpo === null) {
            return new FormularioLido(erroGeral: self::NAO_E_O_FORMULARIO);
        }

        $valores = [];
        $autores = [];
        $avisos = [];
        $atual = null;
        $naTabelaDeAutores = false; // só a tabela logo depois de "Autores" é lida
        $blocos = iterator_to_array($this->blocos($corpo), false);
        foreach ($blocos as $posicao => $no) {
            if ($no->localName === 'tbl') {
                if ($naTabelaDeAutores) {
                    [$autores, $aviso] = $this->autores($no);
                    array_push($avisos, ...$aviso);
                }
                $naTabelaDeAutores = false;
                $atual = null;

                continue;
            }
            $texto = trim($this->texto($no));
            if ($texto === '') {
                continue;
            }
            $tabelaDepois = ($blocos[$posicao + 1] ?? null)?->localName === 'tbl';
            $rotulo = $tabelaDepois && str_starts_with(ColunasProjeto::normalizar($texto), 'autores')
                ? [self::AUTORES, null]
                : $this->rotulo($texto);
            $naTabelaDeAutores = ($rotulo[0] ?? null) === self::AUTORES;
            if ($rotulo === null) {
                if ($atual !== null) {
                    $valores[$atual][] = $texto;
                }
            } elseif (in_array($rotulo[0], [self::AUTORES, self::LINKS_DE_APOIO], true)) {
                $atual = null;
            } else {
                [$atual, $valor] = $rotulo;
                $valores[$atual] = [$valor];
            }
        }

        if ($valores === []) {
            return new FormularioLido(erroGeral: self::NAO_E_O_FORMULARIO);
        }

        $dados = [];
        foreach (array_keys(self::TITULOS) as $campo) {
            $valor = trim(implode("\n", array_filter($valores[$campo] ?? [], fn ($parte) => $parte !== '')));
            $valor = $valor === '' ? null : mb_substr($valor, 0, self::MAXIMO_CARACTERES);
            if ($valor !== null && str_starts_with($campo, 'data_')) {
                $data = $this->data($valor);
                if ($data === null) {
                    $avisos[] = self::TITULOS[$campo].": “{$valor}” não é uma data";
                }
                $valor = $data;
            }
            $dados[$campo] = $valor;
        }

        return new FormularioLido($dados, $autores, $avisos);
    }

    // O <w:body> do document.xml, ou null se o arquivo não é um .docx legível.
    private function corpo(string $caminho): ?DOMElement
    {
        $zip = new ZipArchive;
        if ($zip->open($caminho) !== true) {
            return null;
        }
        $tamanho = $zip->statName('word/document.xml')['size'] ?? null;
        $xml = $tamanho !== null && $tamanho <= self::MAXIMO_XML_BYTES ? $zip->getFromName('word/document.xml') : false;
        $zip->close();

        $documento = new DOMDocument;
        if ($xml === false || ! @$documento->loadXML($xml, LIBXML_NONET)) {
            return null;
        }
        $xpath = new DOMXPath($documento);
        $xpath->registerNamespace('w', self::W);
        $corpo = $xpath->query('/w:document/w:body')->item(0);

        return $corpo instanceof DOMElement ? $corpo : null;
    }

    // Parágrafos e tabelas na ordem do documento, entrando nos controles de conteúdo (w:sdt) e afins.
    private function blocos(DOMElement $pai): \Generator
    {
        foreach ($pai->childNodes as $no) {
            if (! $no instanceof DOMElement || $no->namespaceURI !== self::W) {
                continue;
            }
            if (in_array($no->localName, ['p', 'tbl'], true)) {
                yield $no;
            } elseif (in_array($no->localName, ['sdt', 'sdtContent', 'customXml', 'smartTag'], true)) {
                yield from $this->blocos($no);
            }
        }
    }

    // Texto visível: só os w:t (fica de fora o texto apagado e o código de campos); quebra de linha
    // (Shift+Enter) vira \n e tabulação, espaço.
    private function texto(DOMElement $no): string
    {
        $texto = '';
        foreach ($no->getElementsByTagNameNS(self::W, '*') as $filho) {
            $texto .= match ($filho->localName) {
                't' => $filho->textContent,
                'br', 'cr' => "\n",
                'tab' => ' ',
                default => '',
            };
        }

        return $texto;
    }

    // [campo, valor] se o parágrafo é um rótulo do formulário ([AUTORES|LINKS_DE_APOIO, null] nos que
    // encerram o campo), ou null se é texto comum.
    // - Com dois-pontos (fora dos parênteses): o que vem antes deles começa pelo começo mínimo e não é
    //   mais longo que o rótulo inteiro. "Linguagem de programação: PHP" é rótulo; "Autores do estudo
    //   disseram: …" e "Linguagem de programação utilizada é a do curso: Java" não.
    // - Sem dois-pontos: começa pelo rótulo inteiro, e o valor é o que vem depois dele.
    private function rotulo(string $texto): ?array
    {
        if (preg_match(self::DOIS_PONTOS, $texto, $partes)) {
            $antes = ColunasProjeto::normalizar(preg_replace('/\([^)]*\)/u', ' ', $partes[1]));
            foreach (self::ROTULOS as $campo => [$comeco, $inteiro]) {
                if ($this->comecaCom($antes, $comeco) && $this->palavras($antes) <= $this->palavras($inteiro)) {
                    return [$campo, trim($partes[2])];
                }
            }

            return $this->fimDeCampo($antes);
        }

        $normalizado = ColunasProjeto::normalizar(str_replace('(', ' (', $texto));
        foreach (self::ROTULOS as $campo => [, $inteiro]) {
            if ($this->comecaCom($normalizado, $inteiro)) {
                return [$campo, $this->semRotulo($texto, $this->palavras($inteiro))];
            }
        }

        return $this->fimDeCampo($normalizado);
    }

    private function fimDeCampo(string $normalizado): ?array
    {
        return match (true) {
            $normalizado === 'autores' => [self::AUTORES, null],
            str_starts_with($normalizado, 'links de apoio') => [self::LINKS_DE_APOIO, null],
            default => null,
        };
    }

    private function comecaCom(string $normalizado, string $rotulo): bool
    {
        return $normalizado === $rotulo || str_starts_with($normalizado, $rotulo.' ');
    }

    private function palavras(string $normalizado): int
    {
        return count(explode(' ', $normalizado));
    }

    // O texto sem as primeiras palavras (o rótulo) e sem os parênteses logo depois delas. As palavras são
    // separadas como em ColunasProjeto::normalizar (espaço, "-" e "_").
    private function semRotulo(string $texto, int $palavras): string
    {
        $resto = preg_replace('/^\s*(?:[^\s\-_(]+[\s\-_]*){'.$palavras.'}/u', '', $texto);

        return trim(preg_replace('/^\s*(?:\([^)]*\)\s*)*/u', '', $resto));
    }

    // [autores, avisos] da tabela: colunas Nome e Qualificação achadas pelo começo do cabeçalho ("Nome
    // completo", "Qualificação/profissão"); linhas sem nome ficam de fora.
    private function autores(DOMElement $tabela): array
    {
        // Cada linha indexada pela coluna da grade: célula que ocupa várias colunas (gridSpan) conta por
        // todas, e a continuação de uma célula mesclada na vertical (vMerge) repete o texto de cima. Nome
        // continuado é o mesmo autor da linha de cima: a linha fica de fora.
        $linhas = [];
        $continuacoes = [];
        $acima = [];
        foreach ($tabela->childNodes as $linha) {
            if ($linha instanceof DOMElement && $linha->localName === 'tr') {
                $celulas = [];
                $continua = [];
                foreach ($linha->childNodes as $celula) {
                    if ($celula instanceof DOMElement && $celula->localName === 'tc') {
                        $coluna = count($celulas);
                        $texto = trim(preg_replace('/\s+/u', ' ', $this->texto($celula)));
                        $vMerge = $this->propriedadeDaCelula($celula, 'vMerge');
                        if ($vMerge !== null && $vMerge !== 'restart') {
                            $texto = $acima[$coluna] ?? '';
                            $continua[$coluna] = true;
                        }
                        $span = max(1, min(64, (int) ($this->propriedadeDaCelula($celula, 'gridSpan') ?? 1)));
                        array_push($celulas, $texto, ...array_fill(0, $span - 1, ''));
                    }
                }
                $linhas[] = $acima = $celulas;
                $continuacoes[] = $continua;
            }
        }
        array_shift($continuacoes);
        $cabecalho = array_map([ColunasProjeto::class, 'normalizar'], array_shift($linhas) ?? []);
        $colunaNome = null;
        $colunaQualificacao = null;
        foreach ($cabecalho as $posicao => $titulo) {
            $colunaNome ??= str_starts_with($titulo, 'nome') ? $posicao : null;
            $colunaQualificacao ??= str_starts_with($titulo, 'qualificacao') ? $posicao : null;
        }
        if ($colunaNome === null) {
            return [[], $linhas === [] ? [] : ['Não achei os autores na tabela: ela precisa de uma coluna “Nome”.']];
        }

        $autores = [];
        foreach ($linhas as $posicao => $celulas) {
            $nome = mb_substr($celulas[$colunaNome] ?? '', 0, 255);
            if ($nome !== '' && ! isset($continuacoes[$posicao][$colunaNome])) {
                $qualificacao = $colunaQualificacao === null ? '' : mb_substr($celulas[$colunaQualificacao] ?? '', 0, 255);
                $autores[] = ['nome' => $nome, 'qualificacao' => $qualificacao === '' ? null : $qualificacao];
            }
        }

        return [$autores, []];
    }

    // w:val de uma propriedade da célula (w:tcPr/w:<nome>): null se ela não existe, '' se existe sem valor.
    private function propriedadeDaCelula(DOMElement $celula, string $nome): ?string
    {
        foreach ($celula->childNodes as $propriedades) {
            if ($propriedades instanceof DOMElement && $propriedades->localName === 'tcPr') {
                foreach ($propriedades->childNodes as $propriedade) {
                    if ($propriedade instanceof DOMElement && $propriedade->localName === $nome) {
                        return $propriedade->getAttributeNS(self::W, 'val');
                    }
                }
            }
        }

        return null;
    }

    // dd/mm/aaaa (também d/m/aa e "-" no lugar de "/"); null se não for uma data válida.
    private function data(string $texto): ?string
    {
        if (! preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{2}|\d{4})$#', $texto, $partes)) {
            return null;
        }
        [, $dia, $mes, $ano] = array_map('intval', $partes);
        $ano += $ano < 100 ? 2000 : 0;

        return checkdate($mes, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : null;
    }
}
