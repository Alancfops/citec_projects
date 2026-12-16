<?php

namespace Tests\Feature\Telas;

use App\Livewire\FormularioProjeto;
use App\Livewire\ImportarProjetos;
use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

// Auditoria de 16/12/2026: criar ou importar um projeto já numa etapa adiantada (ou concluído) mexe nas etapas
// como "Mudar etapas" mexeria; quem não pode mudar essas etapas não cria nelas. "Não finalizado" pela importação
// pede "Criar e editar projetos" (a mesma permissão do botão "Marcar como não finalizado").
class CriarEmEtapaComPermissaoTest extends TestCase
{
    private function conta(array $permissoes): Usuario
    {
        $conta = new Usuario(['nome' => 'Editora', 'email' => 'editora@cesmac.edu.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => $permissoes]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->actingAs($conta);

        return $conta;
    }

    private function formulario(string $etapa)
    {
        return Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2'), 'etapa' => $etapa])
            ->set('nome', 'Projeto adiantado');
    }

    public function test_etapas_alteradas_ao_criar_em_cada_destino(): void
    {
        $this->assertSame([], Etapa::alteradasAoCriarEm('requisitos'));
        $this->assertSame(['requisitos', 'design', 'desenvolvimento'], Etapa::alteradasAoCriarEm('desenvolvimento'));
        $this->assertSame(Etapa::NOMES, Etapa::alteradasAoCriarEm('concluido'));
    }

    public function test_formulario_recusa_etapa_que_a_conta_nao_pode_mudar(): void
    {
        $this->conta(['ver_quadro', 'editar_projetos', 'mudar_etapas', 'etapa_requisitos', 'etapa_design']);

        $tela = $this->formulario('desenvolvimento')->call('salvar')->assertHasErrors('etapa');
        $this->assertSame('Você não tem permissão para mexer na etapa Desenvolvimento. Crie o projeto em Requisitos.', $tela->errors()->first('etapa'));
        $this->formulario('concluido')->call('salvar')->assertHasErrors('etapa');
        $this->assertFalse(Projeto::where('nome', 'Projeto adiantado')->exists());

        $this->formulario('design')->call('salvar')->assertHasNoErrors();
        $this->assertSame('em_andamento', Projeto::where('nome', 'Projeto adiantado')->firstOrFail()->status);
    }

    public function test_sem_mudar_etapas_so_cria_na_primeira(): void
    {
        $this->conta(['ver_quadro', 'editar_projetos']);

        $this->formulario('design')->call('salvar')->assertHasErrors('etapa');
        $this->formulario('requisitos')->call('salvar')->assertHasNoErrors();
        $this->assertSame('nao_iniciado', Projeto::where('nome', 'Projeto adiantado')->firstOrFail()->status);
    }

    public function test_mais_do_quadro_em_etapa_sem_permissao_abre_na_primeira(): void
    {
        $this->conta(['ver_quadro', 'editar_projetos']);

        Livewire::test(QuadroProjetos::class)->call('novo', 'desenvolvimento')->assertSet('painel', 'novo')->assertSet('etapa', '');
    }

    public function test_importacao_poe_em_erro_a_linha_em_etapa_ou_status_sem_permissao(): void
    {
        // Pode importar e mudar só Requisitos; não edita projetos (não marca "Não finalizado").
        $this->conta(['ver_quadro', 'importar', 'mudar_etapas', 'etapa_requisitos']);
        $planilha = "Projeto;Status;Requisitos;Prototipagem\n"
            ."Só requisitos;;Em andamento;\n"
            ."Com prototipagem;;Concluída;Em andamento\n"
            ."Concluído pelo status;Concluído;;\n"
            ."Pausado;Não finalizado;;\n"
            .";Inventado;;\n"; // linha sem nome: erro comum, depois dos de permissão na planilha

        $tela = Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('arquivo', UploadedFile::fake()->createWithContent('projetos.csv', $planilha));

        $this->assertSame(['Só requisitos'], array_column(array_column($tela->get('novos'), 'atributos'), 'nome'));
        $erros = collect($tela->get('erros'))->mapWithKeys(fn ($erro) => [$erro['linha'] => implode(' ', $erro['mensagens'])]);
        $this->assertSame([3, 4, 5, 6], $erros->keys()->all()); // na ordem da planilha
        $this->assertStringContainsString('etapa Prototipagem', $erros[3]);
        $this->assertStringContainsString('Não finalizado', $erros[5]);

        $tela->call('importar');
        $this->assertTrue(Projeto::where('nome', 'Só requisitos')->exists());
        $this->assertFalse(Projeto::whereIn('nome', ['Com prototipagem', 'Concluído pelo status', 'Pausado'])->exists());
    }
}
