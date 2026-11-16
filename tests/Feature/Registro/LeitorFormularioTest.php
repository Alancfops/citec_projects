<?php

namespace Tests\Feature\Registro;

use App\Registro\FormularioLido;
use App\Registro\LeitorFormulario;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\MontaFormularioDocx;
use Tests\TestCase;

// Leitura do .docx do "Roteiro Registro de Software" do NIT.
class LeitorFormularioTest extends TestCase
{
    use MontaFormularioDocx;

    private const AUTOR = ['Bia Rocha Lima', '000.000.000-00', 'Estudante', 'bia@exemplo.com', '(82) 9999-0000'];

    private function ler(UploadedFile $arquivo): FormularioLido
    {
        return (new LeitorFormulario)->ler($arquivo->getRealPath());
    }

    public function test_le_campos_no_mesmo_paragrafo_e_nos_seguintes(): void
    {
        $lido = $this->ler($this->formularioPreenchido([self::AUTOR]));

        $this->assertNull($lido->erroGeral);
        $this->assertSame('Identifica Foto', $lido->dados['nome_software']);
        $this->assertSame("Reconhece rostos.\nFunciona offline.", $lido->dados['resumo']);
        $this->assertSame('IF-01', $lido->dados['campo_atuacao']);
        $this->assertSame('AP-01', $lido->dados['tipo_programa']);
        $this->assertSame(['2026-02-03', '2026-03-05'], [$lido->dados['data_criacao'], $lido->dados['data_publicacao']]);
        $this->assertSame('PHP, JavaScript', $lido->dados['linguagem']);
        $this->assertSame(['abc123', 'SHA-512'], [$lido->dados['hash'], $lido->dados['versao_hash']]);
        $this->assertSame([['nome' => 'Bia Rocha Lima', 'qualificacao' => 'Estudante']], $lido->autores);
        $this->assertSame([], $lido->avisos);
    }

    public function test_cpf_email_e_telefone_nao_saem_do_leitor(): void
    {
        $serializado = serialize($this->ler($this->formularioPreenchido([self::AUTOR])));

        foreach (['000.000.000-00', 'bia@exemplo.com', '9999-0000'] as $dadoPessoal) {
            $this->assertStringNotContainsString($dadoPessoal, $serializado);
        }
    }

    // Linha do resumo que começa com um rótulo, mas não tem cara de rótulo: continua no resumo.
    public function test_linha_do_resumo_que_comeca_com_rotulo_fica_no_resumo(): void
    {
        $lido = $this->ler($this->formularioDocx([
            'Nome do Software: X',
            'Resumo do que o software faz:',
            'Linguagem de programação é o foco do curso.',
            'Autores do estudo original publicaram: em 2020.',
            'Linguagem de programação utilizada: PHP',
        ]));

        $this->assertSame("Linguagem de programação é o foco do curso.\nAutores do estudo original publicaram: em 2020.", $lido->dados['resumo']);
        $this->assertSame('PHP', $lido->dados['linguagem']);
    }

    // Linha do resumo com o rótulo inteiro e dois-pontos mais adiante: continua no resumo.
    public function test_linha_do_resumo_com_rotulo_inteiro_e_dois_pontos_depois_fica_no_resumo(): void
    {
        $lido = $this->ler($this->formularioDocx([
            'Resumo do que o software faz:',
            'Linguagem de programação utilizada é a mesma do curso: Java.',
        ]));

        $this->assertSame('Linguagem de programação utilizada é a mesma do curso: Java.', $lido->dados['resumo']);
        $this->assertNull($lido->dados['linguagem']);
    }

    // Dois-pontos dentro dos parênteses do rótulo (um endereço) não contam.
    public function test_dois_pontos_dentro_dos_parenteses_do_rotulo(): void
    {
        $lido = $this->ler($this->formularioDocx(['Tipo de Programa (ver https://www.gov.br/inpi/tipos.pdf): AP-01']));

        $this->assertSame('AP-01', $lido->dados['tipo_programa']);
    }

    // Cabeçalho dos autores escrito de outro jeito: vale porque a tabela vem logo depois.
    public function test_cabecalho_dos_autores_escrito_de_outro_jeito(): void
    {
        foreach (['Autores (preencher a tabela abaixo)', 'AUTORES DO SOFTWARE:', 'Autores.'] as $cabecalho) {
            $lido = $this->ler($this->formularioDocx(['Versão do código hash: SHA-512', $cabecalho], [['Ana Lima', '', 'Estudante', '', '']]));

            $this->assertSame([['nome' => 'Ana Lima', 'qualificacao' => 'Estudante']], $lido->autores, $cabecalho);
            $this->assertSame('SHA-512', $lido->dados['versao_hash'], $cabecalho);
        }
    }

    public function test_links_de_apoio_escrito_de_outro_jeito_encerra_o_campo(): void
    {
        $lido = $this->ler($this->formularioDocx(['Versão do código hash: SHA-512', 'Links de apoio e referências:', 'https://www.gov.br/inpi']));

        $this->assertSame('SHA-512', $lido->dados['versao_hash']);
    }

    // Rótulo encurtado ainda vale quando tem dois-pontos.
    public function test_rotulo_encurtado_com_dois_pontos(): void
    {
        $lido = $this->ler($this->formularioDocx(['Linguagem de programação: PHP', 'Campo de Atuação: IF-01']));

        $this->assertSame(['PHP', 'IF-01'], [$lido->dados['linguagem'], $lido->dados['campo_atuacao']]);
    }

    // Valor escrito logo depois do rótulo completo, sem os dois-pontos.
    public function test_valor_sem_dois_pontos_depois_do_rotulo(): void
    {
        $lido = $this->ler($this->formularioDocx([
            'Nome do Software Identifica Foto',
            'Campo de Atuação do software (ver arquivo campo_de_aplicacao.pdf) IF-01',
            'Linguagem de programação utilizada PHP',
            'Código Hash abc123',
        ]));

        $this->assertSame('Identifica Foto', $lido->dados['nome_software']);
        $this->assertSame('IF-01', $lido->dados['campo_atuacao']);
        $this->assertSame('PHP', $lido->dados['linguagem']);
        $this->assertSame('abc123', $lido->dados['hash']);
    }

    public function test_formulario_em_branco_e_valido_e_vazio(): void
    {
        $lido = $this->ler($this->formularioDocx([
            'Roteiro Registro de Software', 'Nome do Software: ', 'Resumo do que o software faz: ',
            'Campo de Atuação do software (ver arquivo campo_de_aplicacao.pdf): ', 'Tipo de Programa (tipo_de_programa.pdf):',
            'Data da Criação:', 'Data da Publicação: ', 'Linguagem de programação utilizada:', 'Código Hash:',
            'Versão do código hash: SHA-512', 'Autores: Nome, CPF, Qualificação/profissão, E-mail, Telefone', 'Links de Apoio: ',
        ], [['', '', '', '', '']]));

        $this->assertNull($lido->erroGeral);
        $this->assertSame(['versao_hash' => 'SHA-512'], array_filter($lido->dados));
        $this->assertSame([], $lido->autores);
    }

    public function test_data_ilegivel_vira_aviso(): void
    {
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', 'Data da Criação: março de 2025']));

        $this->assertNull($lido->dados['data_criacao']);
        $this->assertSame(['Data da criação: “março de 2025” não é uma data'], $lido->avisos);
    }

    public function test_arquivo_que_nao_e_o_formulario(): void
    {
        $lido = $this->ler($this->formularioDocx(['Ata da reunião', 'Pauta: orçamento']));

        $this->assertSame('Esse arquivo não parece o formulário de registro do NIT.', $lido->erroGeral);
    }

    public function test_zip_quebrado_nao_lanca_excecao(): void
    {
        $lido = $this->ler(UploadedFile::fake()->createWithContent('f.docx', 'não é zip'));

        $this->assertSame('Esse arquivo não parece o formulário de registro do NIT.', $lido->erroGeral);
    }

    // Shift+Enter no Word (w:br) quebra a linha; texto apagado com controle de alterações não entra.
    public function test_quebra_de_linha_e_texto_apagado(): void
    {
        $lido = $this->ler($this->formularioDocx([
            'Nome do Software: X',
            '<w:p><w:r><w:t>Resumo do que o software faz: Reconhece rostos.</w:t><w:br/><w:t>Funciona offline.</w:t></w:r><w:del><w:r><w:delText> Versão antiga.</w:delText></w:r></w:del></w:p>',
        ]));

        $this->assertSame("Reconhece rostos.\nFunciona offline.", $lido->dados['resumo']);
    }

    // Controle de conteúdo do Word em volta do parágrafo (w:sdt).
    public function test_le_paragrafo_dentro_de_controle_de_conteudo(): void
    {
        $lido = $this->ler($this->formularioDocx([
            '<w:sdt><w:sdtContent><w:p><w:r><w:t>Nome do Software: Identifica Foto</w:t></w:r></w:p></w:sdtContent></w:sdt>',
        ]));

        $this->assertSame('Identifica Foto', $lido->dados['nome_software']);
    }

    public function test_autores_so_da_tabela_depois_de_autores_e_nome_pelo_comeco(): void
    {
        $outraTabela = '<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Nome</w:t></w:r></w:p></w:tc></w:tr><w:tr><w:tc><w:p><w:r><w:t>Não é autor</w:t></w:r></w:p></w:tc></w:tr></w:tbl>';
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', $outraTabela, 'Autores:'],
            [['Ana Lima', 'Estudante']], cabecalhoAutores: ['Nome completo', 'Qualificação/profissão']));

        $this->assertSame([['nome' => 'Ana Lima', 'qualificacao' => 'Estudante']], $lido->autores);
    }

    // Célula que ocupa duas colunas (gridSpan) não empurra as colunas seguintes.
    public function test_celula_mesclada_na_horizontal_nao_desloca_colunas(): void
    {
        $nomeLargo = '<w:tc><w:tcPr><w:gridSpan w:val="2"/></w:tcPr><w:p><w:r><w:t>Ana Lima</w:t></w:r></w:p></w:tc>';
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', 'Autores:'],
            [[$nomeLargo, 'Estudante']], cabecalhoAutores: ['Nome', 'CPF', 'Qualificação']));

        $this->assertSame([['nome' => 'Ana Lima', 'qualificacao' => 'Estudante']], $lido->autores);
    }

    // Célula mesclada na vertical (vMerge): as linhas de baixo repetem o valor da primeira.
    public function test_celula_mesclada_na_vertical_repete_o_valor(): void
    {
        $inicio = '<w:tc><w:tcPr><w:vMerge w:val="restart"/></w:tcPr><w:p><w:r><w:t>Estudante</w:t></w:r></w:p></w:tc>';
        $continua = '<w:tc><w:tcPr><w:vMerge/></w:tcPr><w:p/></w:tc>';
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', 'Autores:'],
            [['Ana Lima', $inicio], ['Bia Rocha', $continua]], cabecalhoAutores: ['Nome', 'Qualificação']));

        $this->assertSame([
            ['nome' => 'Ana Lima', 'qualificacao' => 'Estudante'],
            ['nome' => 'Bia Rocha', 'qualificacao' => 'Estudante'],
        ], $lido->autores);
    }

    // Nome mesclado na vertical: a linha de baixo é o mesmo autor, não um autor repetido.
    public function test_nome_mesclado_na_vertical_nao_repete_o_autor(): void
    {
        $inicio = '<w:tc><w:tcPr><w:vMerge w:val="restart"/></w:tcPr><w:p><w:r><w:t>Ana Lima</w:t></w:r></w:p></w:tc>';
        $continua = '<w:tc><w:tcPr><w:vMerge/></w:tcPr><w:p/></w:tc>';
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', 'Autores:'],
            [[$inicio, 'Estudante'], [$continua, '(82) 9999-0000']], cabecalhoAutores: ['Nome', 'Qualificação']));

        $this->assertSame([['nome' => 'Ana Lima', 'qualificacao' => 'Estudante']], $lido->autores);
    }

    public function test_tabela_de_autores_sem_coluna_nome_vira_aviso(): void
    {
        $lido = $this->ler($this->formularioDocx(['Nome do Software: X', 'Autores:'], [['Ana Lima', 'Estudante']], cabecalhoAutores: ['Pessoa', 'Cargo']));

        $this->assertSame([], $lido->autores);
        $this->assertSame(['Não achei os autores na tabela: ela precisa de uma coluna “Nome”.'], $lido->avisos);
    }

    public function test_document_xml_grande_demais_e_recusado(): void
    {
        $caminho = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive;
        $zip->open($caminho, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', str_repeat(' ', LeitorFormulario::MAXIMO_XML_BYTES + 1)); // comprime para quase nada
        $zip->close();

        $lido = (new LeitorFormulario)->ler($caminho);
        unlink($caminho);

        $this->assertSame('Esse arquivo não parece o formulário de registro do NIT.', $lido->erroGeral);
    }
}
