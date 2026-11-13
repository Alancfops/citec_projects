<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use ZipArchive;

// Monta um .docx mínimo no formato do "Roteiro Registro de Software" do NIT: um parágrafo por item e a
// tabela de autores logo depois do parágrafo que começa com "Autores".
trait MontaFormularioDocx
{
    protected function formularioDocx(array $paragrafos, array $linhasAutores = [], string $nome = 'formulario.docx', array $cabecalhoAutores = ['Nome', 'CPF', 'Qualificação', 'E-mail', 'Telefone']): UploadedFile
    {
        $p = fn (string $texto) => '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($texto, ENT_XML1).'</w:t></w:r></w:p>';
        // Célula que começa com "<w:tc" entra como XML cru (células mescladas).
        $celula = fn (string $texto) => str_starts_with($texto, '<w:tc') ? $texto : '<w:tc>'.$p($texto).'</w:tc>';
        $tabela = '<w:tbl>'.implode('', array_map(fn (array $linha) => '<w:tr>'.implode('', array_map($celula, $linha)).'</w:tr>',
            [$cabecalhoAutores, ...$linhasAutores])).'</w:tbl>';

        // Item que começa com "<" entra como XML cru (para testar estruturas do Word). A tabela só entra
        // quando há linhas de autores, depois do parágrafo que começa com "Autores" (qualquer caixa).
        $corpo = '';
        foreach ($paragrafos as $texto) {
            $comTabela = $linhasAutores !== [] && str_starts_with(mb_strtolower($texto), 'autores');
            $corpo .= (str_starts_with($texto, '<') ? $texto : $p($texto)).($comTabela ? $tabela : '');
        }

        $caminho = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($caminho, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$corpo.'</w:body></w:document>');
        $zip->close();

        return UploadedFile::fake()->createWithContent($nome, (string) file_get_contents($caminho));
    }

    // O formulário preenchido (dados fictícios), com os autores dados.
    protected function formularioPreenchido(array $linhasAutores, string $nome = 'formulario.docx', string $software = 'Identifica Foto'): UploadedFile
    {
        return $this->formularioDocx([
            'Roteiro Registro de Software',
            "Nome do Software: {$software}",
            'Resumo do que o software faz:', 'Reconhece rostos.', 'Funciona offline.',
            'Campo de Atuação do software (ver arquivo campo_de_aplicacao.pdf): IF-01',
            'Tipo de Programa (tipo_de_programa.pdf): AP-01',
            'Data da Criação: 03/02/2026', 'Data da Publicação: 5/3/26',
            'Linguagem de programação utilizada: PHP, JavaScript',
            'Código Hash: abc123', 'Versão do código hash: SHA-512',
            'Autores: Nome, CPF, Qualificação/profissão, E-mail, Telefone',
            'Links de Apoio:', 'https://www.gov.br/inpi/pt-br/servicos/programas-de-computador',
        ], $linhasAutores, $nome);
    }
}
