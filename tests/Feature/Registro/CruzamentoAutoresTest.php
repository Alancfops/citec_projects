<?php

namespace Tests\Feature\Registro;

use App\Registro\CruzamentoAutores;
use Tests\TestCase;

// Quem do formulário é dev: o nome do dev no quadro (curto) contido no nome do autor (completo).
class CruzamentoAutoresTest extends TestCase
{
    private function autor(string $nome, ?string $qualificacao = null): array
    {
        return ['nome' => $nome, 'qualificacao' => $qualificacao];
    }

    public function test_dev_casa_por_todas_as_palavras_sem_acento(): void
    {
        $r = (new CruzamentoAutores)->cruzar(['Ana', 'joão souza', 'Caio'],
            [$this->autor('Ana Beatriz Lima'), $this->autor('Joao Pedro Souza'), $this->autor('Prof. Reis', 'Professor')]);

        $this->assertSame(['Ana' => 'Ana Beatriz Lima', 'joão souza' => 'Joao Pedro Souza'], $r['trocas']);
        $this->assertSame([true, true, false], array_column($r['autores'], 'dev'));
        $this->assertSame('Professor', $r['autores'][2]['qualificacao']);
        $this->assertSame([], $r['avisos']);
    }

    public function test_ambiguo_nao_troca_e_avisa(): void
    {
        $r = (new CruzamentoAutores)->cruzar(['Ana'], [$this->autor('Ana Lima'), $this->autor('Ana Souza')]);

        $this->assertSame([], $r['trocas']);
        $this->assertSame([false, false], array_column($r['autores'], 'dev'));
        $this->assertSame(['Não deu para saber qual autor é Ana.'], $r['avisos']);
    }

    // "Ana" e "Ana Lima" no quadro, um autor "Ana Lima": o autor casa com os dois devs.
    public function test_autor_que_casa_com_dois_devs_nao_troca(): void
    {
        $r = (new CruzamentoAutores)->cruzar(['Ana', 'Ana Lima'], [$this->autor('Ana Lima')]);

        $this->assertSame([], $r['trocas']);
        $this->assertFalse($r['autores'][0]['dev']);
        $this->assertSame(['Não deu para saber qual autor é Ana.', 'Não deu para saber qual autor é Ana Lima.'], $r['avisos']);
    }

    public function test_projeto_sem_devs_todos_sao_autores(): void
    {
        $r = (new CruzamentoAutores)->cruzar([], [$this->autor('Ana Lima')]);

        $this->assertSame(['autores' => [['nome' => 'Ana Lima', 'qualificacao' => null, 'dev' => false]], 'trocas' => [], 'avisos' => []], $r);
    }
}
