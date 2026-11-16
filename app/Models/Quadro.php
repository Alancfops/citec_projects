<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Stringable;

class Quadro extends Model implements Stringable
{
    protected $table = 'quadros';

    protected $fillable = ['semestre'];

    // Histórico permanente: quadro com projetos não é apagado (a FK no banco recusa).
    public function projetos(): HasMany
    {
        return $this->hasMany(Projeto::class);
    }

    // Só o semestre vazio sai (criado por engano): sem projetos, sem projetos transferidos dele (o selo
    // "Transferido de" aponta para ele) e que não seja o vigente (a raiz o recriaria na hora).
    public function podeSerExcluido(): bool
    {
        return $this->motivoParaNaoExcluir() === null;
    }

    // O aviso do botão "Excluir semestre" quando ele não pode sair (null = pode).
    public function motivoParaNaoExcluir(): ?string
    {
        $projetos = $this->projetos()->count();

        return match (true) {
            $projetos > 0 => "O semestre {$this->semestre} não pode ser excluído porque tem ".($projetos === 1 ? '1 projeto. Exclua ou transfira o projeto antes.' : "{$projetos} projetos. Exclua ou transfira os projetos antes."),
            $this->ehVigente() => "O semestre {$this->semestre} é o vigente e não pode ser excluído.",
            Projeto::where('quadro_origem_id', $this->id)->exists() => "O semestre {$this->semestre} não pode ser excluído porque projetos foram transferidos dele para outros semestres.",
            default => null,
        };
    }

    // Um projeto criado ou transferido para cá entre a conferência e o delete: a FK recusa (false).
    public function excluir(): bool
    {
        if (! $this->podeSerExcluido()) {
            return false;
        }

        try {
            return (bool) $this->delete();
        } catch (QueryException) {
            return false;
        }
    }

    public static function regras(): array
    {
        return ['semestre' => ['required', 'string', 'regex:/\A\d{4}\.[12]\z/', Rule::unique('quadros', 'semestre')]];
    }

    public static function mensagens(): array
    {
        return [
            'semestre.required' => 'deve estar no formato AAAA.1 ou AAAA.2',
            'semestre.string' => 'deve estar no formato AAAA.1 ou AAAA.2',
            'semestre.regex' => 'deve estar no formato AAAA.1 ou AAAA.2',
            'semestre.unique' => 'já existe',
        ];
    }

    public function scopeRecentesPrimeiro(Builder $query): void
    {
        $query->orderByDesc('semestre');
    }

    // O semestre da data da máquina (não o mais recente: um semestre futuro criado antes da hora
    // só vira o vigente quando a data chegar).
    public static function vigente(): ?self
    {
        return static::where('semestre', static::semestrePara(Carbon::today()))->first();
    }

    // createOrFirst resolve a corrida de dois acessos simultâneos quando o semestre ainda não existe.
    public static function vigenteOuCriar(): self
    {
        return static::vigente() ?? static::createOrFirst(['semestre' => static::semestrePara(Carbon::today())]);
    }

    public static function semestrePara(Carbon $data): string
    {
        return $data->year.'.'.($data->month <= 6 ? 1 : 2);
    }

    public static function proximoSemestreSugerido(): string
    {
        return static::recentesPrimeiro()->first()?->proximoSemestre() ?? static::semestrePara(Carbon::today());
    }

    // Dois cliques simultâneos: o índice único recusa o segundo (null = já existe). A transação vira
    // savepoint quando já há uma aberta, para o erro não invalidar a transação de fora.
    public static function criarProximo(string $semestre): ?self
    {
        try {
            return DB::transaction(fn () => static::create(['semestre' => $semestre]));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    // Os projetos deste semestre que a conta enxerga (Desenvolvedor e Cliente: só os ligados a ela).
    public function projetosVisiveisPara(?Usuario $usuario): HasMany
    {
        return $usuario ? $this->projetos()->visiveisPara($usuario) : $this->projetos();
    }

    // Semestres do menu, com projetos_count (e as $contagens extras) só dos projetos que a conta enxerga:
    // todos; para quem vê só projetos ligados, os que têm algum deles e o aberto.
    public static function doMenu(Usuario $usuario, self $aberto, array $contagens = []): Collection
    {
        $contagens = ['projetos' => fn ($projetos) => $projetos, ...$contagens];
        $quadros = static::recentesPrimeiro()->withCount(array_map(
            fn (\Closure $filtro) => fn (Builder $projetos) => $filtro($projetos->visiveisPara($usuario)), $contagens))->get();

        return $usuario->veSoProjetosLigados()
            ? $quadros->filter(fn (self $quadro) => $quadro->projetos_count > 0 || $quadro->is($aberto))->values()
            : $quadros;
    }

    // Onde a conta cai sem semestre na rota: o vigente; para quem vê só projetos ligados, o semestre mais
    // recente com algum deles (sem nenhum, o vigente, vazio).
    public static function inicialPara(Usuario $usuario): self
    {
        if ($usuario->veSoProjetosLigados()) {
            $comProjeto = static::recentesPrimeiro()->whereHas('projetos', fn (Builder $projetos) => $projetos->visiveisPara($usuario))->first();
            if ($comProjeto) {
                return $comProjeto;
            }
        }

        return static::vigenteOuCriar();
    }

    // Conta o quadro inteiro (independe de busca, filtro e página) numa única consulta agrupada.
    public function contagensPorStatus(?Usuario $usuario = null): array
    {
        $contagens = $this->projetosVisiveisPara($usuario)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_combine(Projeto::STATUS, array_map(fn ($status) => (int) ($contagens[$status] ?? 0), Projeto::STATUS));
    }

    // Números do topo do modo apresentação, com as mesmas regras dos cartões (Projeto::apresentavel).
    // Devs e cursos repetidos contam uma vez (sem diferenciar caixa, acento e espaços nas pontas; vazio não conta).
    public function numerosDaApresentacao(): array
    {
        $projetos = fn () => $this->projetos()->apresentavel();
        $distintos = fn (string $expressao) => "count(DISTINCT NULLIF(lower(unaccent(trim({$expressao}))), ''))";
        $contagens = $projetos()->toBase()->selectRaw('count(*) AS projetos, '.$distintos('projetos.curso_setor_solicitante').' AS cursos')->first();
        $devs = DB::query()->fromSub($projetos()->toBase()->selectRaw('unnest(projetos.devs_responsaveis) AS dev'), 'devs')
            ->selectRaw($distintos('dev').' AS total')->value('total');

        return [
            'projetos' => (int) $contagens->projetos,
            'devs' => (int) $devs,
            'cursos' => (int) $contagens->cursos,
            'registrados' => $projetos()->registrado()->count(),
        ];
    }

    public function pendentesDeRegistro(): int
    {
        return $this->projetos()->pendenteDeRegistro()->count();
    }

    public function proximoSemestre(): string
    {
        [$ano, $periodo] = array_map('intval', explode('.', $this->semestre));

        return $periodo === 1 ? "{$ano}.2" : ($ano + 1).'.1';
    }

    // Meses do semestre por extenso, para o cabeçalho do quadro (ex.: "Julho — Dezembro, 2026").
    public function periodo(): string
    {
        [$ano, $periodo] = explode('.', $this->semestre);

        return ($periodo === '1' ? 'Janeiro — Junho' : 'Julho — Dezembro').", {$ano}";
    }

    // Pela data, sem consultar o banco (o menu pergunta isso para cada semestre).
    public function ehVigente(): bool
    {
        return $this->semestre === static::semestrePara(Carbon::today());
    }

    // Semestre criado antes da hora ("AAAA.N" compara bem como texto: ano com 4 dígitos, período 1 ou 2).
    public function ehFuturo(): bool
    {
        return strcmp($this->semestre, static::semestrePara(Carbon::today())) > 0;
    }

    // Primeiro dia do semestre: 01/01 (AAAA.1) ou 01/07 (AAAA.2).
    public function inicio(): Carbon
    {
        [$ano, $periodo] = array_map('intval', explode('.', $this->semestre));

        return Carbon::create($ano, $periodo === 1 ? 1 : 7, 1);
    }

    public function __toString(): string
    {
        return (string) $this->semestre;
    }
}
