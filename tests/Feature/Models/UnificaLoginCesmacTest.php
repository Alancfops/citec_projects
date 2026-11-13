<?php

namespace Tests\Feature\Models;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Migration de 13/11/2026: usuario_cesmac e matricula viram login_cesmac. A conta da CITEC fica externa
// mesmo se tinha um usuário CESMAC (senão perderia o login com senha, e o SSO pode estar fora do ar).
class UnificaLoginCesmacTest extends TestCase
{
    public function test_junta_os_dois_campos_e_a_citec_continua_externa(): void
    {
        $migracao = require database_path('migrations/2026_11_13_120000_unifica_login_cesmac_em_usuarios.php');
        $migracao->down();
        DB::table('usuarios')->where('email', 'citec@cesmac.edu.br')->update(['usuario_cesmac' => 'citec.cesmac']);
        DB::table('usuarios')->where('email', 'ana.souza@cesmac.edu.br')->update(['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234']);
        DB::table('usuarios')->where('email', 'lucas.pereira@cesmac.edu.br')->update(['usuario_cesmac' => null, 'matricula' => '20265555']);

        $migracao->up();

        $this->assertNull(Usuario::porEmail('citec@cesmac.edu.br')->login_cesmac);
        $this->assertTrue(Usuario::porEmail('citec@cesmac.edu.br')->usaSenha());
        $this->assertSame('ana.souza', Usuario::porEmail('ana.souza@cesmac.edu.br')->login_cesmac, 'com os dois, fica o usuário CESMAC');
        $this->assertSame('20265555', Usuario::porEmail('lucas.pereira@cesmac.edu.br')->login_cesmac);
    }
}
