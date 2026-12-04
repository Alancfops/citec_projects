<?php

namespace Tests\Feature;

use App\Livewire\UsuariosPermissoes;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

// A primeira versão em produção (12/2026) vai sem o registro de software: a área "Acompanhar registro", a
// etapa Registro com o certificado, o formulário do NIT, a API do Hub de Aplicativos e as fotos do Hub.
// O código está guardado na branch feat/registro; as tabelas e colunas continuam no banco, sem uso.
class SemRegistroTest extends TestCase
{
    private const CHAVES_DO_REGISTRO = ['ver_registro', 'mudar_etapas_registro', 'exportar_registro', 'fotos_hub'];

    public function test_os_enderecos_do_registro_nao_existem(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        $this->get('/registro')->assertNotFound();
        $this->get("/quadros/{$quadro->id}/registro")->assertNotFound();
        $this->get("/quadros/{$quadro->id}/registro/exportar/csv")->assertNotFound();
        $this->get('/fotos-hub/1')->assertNotFound();
    }

    public function test_a_api_do_hub_de_aplicativos_nao_existe(): void
    {
        $this->sairDaConta();

        $this->getJson('/api/aplicativos')->assertNotFound();
        $this->getJson('/api/aplicativos/filtros')->assertNotFound();
        $this->getJson('/api/aplicativos/1')->assertNotFound();
        $this->getJson('/api/aplicativos/fotos/1')->assertNotFound();
    }

    public function test_o_catalogo_de_permissoes_nao_tem_o_registro(): void
    {
        $this->assertSame([], array_intersect(self::CHAVES_DO_REGISTRO, array_keys(PreviaAcessos::PERMISSOES)));
        $this->assertArrayNotHasKey('registro', PreviaAcessos::AREAS);
        foreach (self::CHAVES_DO_REGISTRO as $chave) {
            $this->assertFalse(Gate::has($chave), "Gate {$chave} ainda existe");
        }
        $this->assertFalse(Gate::has('ver_projetos'));
    }

    public function test_os_perfis_prontos_nao_tem_o_registro(): void
    {
        $perfis = collect(PreviaAcessos::perfis());

        $this->assertNull($perfis->firstWhere('id', 'registro'));
        foreach ($perfis as $perfil) {
            $this->assertSame([], array_diff($perfil['permissoes'], array_keys(PreviaAcessos::PERMISSOES)), "Perfil {$perfil['id']}");
        }
    }

    // Contas Personalizado gravadas antes ainda podem ter as chaves antigas no banco: são ignoradas.
    public function test_chaves_antigas_gravadas_na_conta_sao_ignoradas(): void
    {
        $usuario = $this->personalizadoComChavesAntigas();
        $this->actingAs($usuario);

        $this->get('/')->assertOk();
        $this->assertSame(['Gerenciador' => ['Ver o quadro de projetos']], PreviaAcessos::resumo($usuario->permissoesEfetivas()));
    }

    // "Nas duas áreas" queria dizer gerenciador + registro; sem o registro, o grupo é só observações e anexos.
    public function test_grupo_de_observacoes_e_anexos_tem_rotulo_proprio(): void
    {
        $this->assertSame(
            ['Observações e anexos' => ['Escrever observações', 'Anexar arquivos']],
            PreviaAcessos::resumo(['observacoes', 'anexos'])
        );
    }

    public function test_editar_conta_com_chaves_antigas_salva_sem_elas(): void
    {
        $usuario = $this->personalizadoComChavesAntigas();

        Livewire::test(UsuariosPermissoes::class)
            ->call('editarUsuario', $usuario->id)
            ->assertSet('formUsuario.permissoes', ['ver_quadro'])
            ->call('salvarUsuario')
            ->assertHasNoErrors();

        $this->assertSame(['ver_quadro'], $usuario->fresh()->permissoes);
    }

    private function personalizadoComChavesAntigas(): Usuario
    {
        $usuario = new Usuario(['nome' => 'Antiga', 'email' => 'antiga@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO,
            'permissoes' => ['ver_quadro', 'ver_registro', 'exportar_registro']]);
        $usuario->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();

        return $usuario;
    }
}
