<?php

namespace Tests\Feature\Telas;

use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

// Input escondido (sr-only = position absolute) precisa de um "relative" no próprio label. Sem isso, ele
// se posiciona pelo primeiro ancestral posicionado (uma janela, um painel) e fica longe da opção; ao
// receber o foco no clique, o navegador rola esse ancestral para mostrá-lo e a tela pula (bug de 29/10,
// achado nas chaves do acesso personalizado).
class InputsEscondidosTest extends TestCase
{
    public function test_todo_input_escondido_fica_preso_ao_proprio_rotulo(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $paginas = [
            '/', '/?visao=etapas', '/?painel=busca', '/?painel=importar', '/?painel=novo', "/?projeto={$projeto->id}",
            route('registro'), route('registro', ['visao' => 'etapas']), route('usuarios'), route('usuarios', ['aba' => 'perfis']),
        ];

        $semRelative = [];
        foreach ($paginas as $pagina) {
            (new Crawler($this->get($pagina)->assertOk()->getContent()))->filter('label input.sr-only')->each(function (Crawler $input) use ($pagina, &$semRelative) {
                if (! in_array('relative', explode(' ', (string) $input->closest('label')->attr('class')), true)) {
                    $semRelative[] = "{$pagina}: input name={$input->attr('name')} id={$input->attr('id')}";
                }
            });
        }

        $this->assertSame([], array_values(array_unique($semRelative)));
    }
}
