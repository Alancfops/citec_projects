<?php

namespace Tests\Feature;

use App\Models\Projeto;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Logins CESMAC gravados antes de o e-mail institucional virar o próprio login (16/12/2026): a migração deixa
// só a parte antes do @ nas contas e no "Acesso CESMAC" dos projetos.
class LoginsCesmacComEmailTest extends TestCase
{
    private const MIGRACAO = 'migrations/2026_12_16_170000_normaliza_logins_cesmac_com_email.php';

    private function conta(string $login): int
    {
        return DB::table('usuarios')->insertGetId(['nome' => "Conta {$login}", 'perfil' => 'design', 'login_cesmac' => $login, 'trocar_senha' => false]);
    }

    private function login(int $id): ?string
    {
        return DB::table('usuarios')->where('id', $id)->value('login_cesmac');
    }

    public function test_migracao_tira_o_dominio_cesmac_dos_logins_das_contas(): void
    {
        $alan = $this->conta('alan.farias@cesmac.edu.br');
        $maiuscula = $this->conta('Bia.Lima@CESMAC.edu.br');
        $outroDominio = $this->conta('carla@gmail.com');

        (require database_path(self::MIGRACAO))->up();

        $this->assertSame(['alan.farias', 'bia.lima', 'carla@gmail.com'], [$this->login($alan), $this->login($maiuscula), $this->login($outroDominio)]);
    }

    public function test_migracao_falha_listando_as_contas_cujo_login_colidiria_e_nao_muda_nada(): void
    {
        $repetida = $this->conta('ana.souza@cesmac.edu.br'); // a Ana dos dados de exemplo já tem "ana.souza"
        $livre = $this->conta('livre.lima@cesmac.edu.br');

        $erro = null;
        try {
            (require database_path(self::MIGRACAO))->up();
        } catch (\RuntimeException $falha) {
            $erro = $falha;
        }

        $this->assertNotNull($erro, 'A migração deveria falhar com login repetido.');
        $this->assertStringContainsString("ids: {$repetida}", $erro->getMessage());

        $this->assertSame(['ana.souza@cesmac.edu.br', 'livre.lima@cesmac.edu.br'], [$this->login($repetida), $this->login($livre)]);
    }

    public function test_migracao_normaliza_os_logins_dos_projetos_sem_repetir(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $outro = $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Sem email', 'logins_texto' => '2021104455']);
        DB::table('projetos')->where('id', $projeto->id)
            ->update(['logins_cesmac' => DB::raw("ARRAY['2021104455','Alan.Farias@cesmac.edu.br','alan.farias','x@gmail.com']::varchar[]")]);

        (require database_path(self::MIGRACAO))->up();

        $this->assertSame(['2021104455', 'alan.farias', 'x@gmail.com'], Projeto::find($projeto->id)->logins_cesmac);
        $this->assertSame(['2021104455'], Projeto::find($outro->id)->logins_cesmac);
    }
}
