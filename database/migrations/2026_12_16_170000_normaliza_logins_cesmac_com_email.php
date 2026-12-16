<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// O e-mail institucional passou a valer como o login CESMAC (16/12/2026): "alan.farias@cesmac.edu.br" é
// "alan.farias". Os logins já gravados com @cesmac.edu.br ficam só com a parte antes do @, nas contas e no
// "Acesso CESMAC" dos projetos. Conta cujo login novo já é de outra conta não muda (a coluna é única): fica
// registrada no log para a CITEC resolver à mão. Sem volta: não dá para saber quem estava escrito como e-mail.
return new class extends Migration
{
    private const SUFIXO = '@cesmac.edu.br';

    public function up(): void
    {
        $contas = DB::table('usuarios')->whereRaw('lower(login_cesmac) like ?', ['%'.self::SUFIXO])->orderBy('id')->get(['id', 'login_cesmac']);
        foreach ($contas as $conta) {
            $login = substr(strtolower(trim($conta->login_cesmac)), 0, -strlen(self::SUFIXO));
            $ocupado = DB::table('usuarios')->where('login_cesmac', $login)->where('id', '!=', $conta->id)->exists();
            if ($login === '' || $ocupado) {
                Log::warning('Migração do login CESMAC com e-mail: conta não alterada, o login já é de outra conta', [
                    'usuario_id' => $conta->id, 'login_cesmac' => $conta->login_cesmac, 'login_novo' => $login,
                ]);

                continue;
            }
            DB::table('usuarios')->where('id', $conta->id)->update(['login_cesmac' => $login]);
        }

        // Cada login sem o domínio, sem repetidos, na ordem em que estava.
        DB::update(<<<'SQL'
            UPDATE projetos p SET logins_cesmac = ARRAY(
                SELECT login::varchar FROM (
                    SELECT regexp_replace(lower(btrim(item)), '@cesmac\.edu\.br$', '') AS login, min(posicao) AS posicao
                    FROM unnest(p.logins_cesmac) WITH ORDINALITY AS u(item, posicao)
                    GROUP BY 1
                ) normalizados
                WHERE login <> ''
                ORDER BY posicao
            )
            WHERE EXISTS (SELECT 1 FROM unnest(p.logins_cesmac) AS item WHERE lower(item) LIKE '%@cesmac.edu.br')
            SQL);
    }

    public function down(): void
    {
        // Normalização de dados: não há como voltar ao texto de antes.
    }
};
