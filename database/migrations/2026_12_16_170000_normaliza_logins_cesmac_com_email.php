<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// O e-mail institucional passou a valer como o login CESMAC (16/12/2026): "alan.farias@cesmac.edu.br" é
// "alan.farias". Os logins já gravados com @cesmac.edu.br ficam só com a parte antes do @, nas contas e no
// "Acesso CESMAC" dos projetos. Se o login novo de alguma conta já for de outra (a coluna é única), a migração
// para sem mudar nada, listando as contas: o deploy não sobe e a CITEC resolve à mão (o formato antigo nem
// aceitava "@", então não se espera nenhuma). Sem volta: não dá para saber quem estava escrito como e-mail.
return new class extends Migration
{
    private const SUFIXO = '@cesmac.edu.br';

    public function up(): void
    {
        $contas = DB::table('usuarios')->whereRaw('lower(login_cesmac) like ?', ['%'.self::SUFIXO])->orderBy('id')->get(['id', 'login_cesmac']);
        $novos = $contas->mapWithKeys(fn ($conta) => [$conta->id => substr(strtolower(trim($conta->login_cesmac)), 0, -strlen(self::SUFIXO))]);
        $colisoes = $novos->filter(fn (string $login, int $id) => $login === ''
            || $novos->filter(fn (string $outro) => $outro === $login)->count() > 1
            || DB::table('usuarios')->where('login_cesmac', $login)->where('id', '!=', $id)->exists());
        if ($colisoes->isNotEmpty()) {
            throw new RuntimeException('Login CESMAC com e-mail: o login sem o domínio já é de outra conta (ou fica vazio). '
                .'Corrija à mão antes de migrar; ids: '.$colisoes->keys()->implode(', '));
        }
        foreach ($novos as $id => $login) {
            DB::table('usuarios')->where('id', $id)->update(['login_cesmac' => $login]);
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
