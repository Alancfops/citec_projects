<?php

namespace App\Models;

use App\Casts\ListaPostgres;
use App\Planilhas\ColunasProjeto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Projeto extends Model
{
    public const STATUS = ['nao_iniciado', 'em_andamento', 'concluido', 'nao_finalizado'];

    public const ROTULOS_STATUS = [
        'nao_iniciado' => 'Não iniciado',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluído',
        'nao_finalizado' => 'Não finalizado',
    ];

    public const ROTULOS_FINALIDADE = [
        'tcc' => 'TCC',
        'mestrado' => 'Mestrado',
        'doutorado' => 'Doutorado',
        'pos_graduacao' => 'Pós-graduação',
        'psic' => 'PSIC',
        'uso_interno' => 'Uso interno',
        'outro' => 'Outro',
    ];

    public const FINALIDADES = ['tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'psic', 'uso_interno', 'outro'];

    public const CAMPOS_TEXTO = ['nome', 'nome_app', 'aluno_solicitante', 'curso_setor_solicitante',
        'finalidade', 'finalidade_outro', 'orientador'];

    // Expressões SQL fixas (nada vindo do usuário): texto sem acento e em minúsculas, para busca e ordenação.
    private const DEVS_SQL = "array_to_string(projetos.devs_responsaveis, ', ')";

    private const PROFESSORES_SQL = "array_to_string(projetos.professor_cliente, ', ')";

    // O título que as telas mostram: o nome do app quando existe, senão o nome (ordenação por "nome").
    private const TITULO_SQL = "coalesce(nullif(projetos.nome_app, ''), projetos.nome)";

    private const TEXTO_BUSCAVEL_SQL = ['projetos.nome', 'projetos.nome_app', self::PROFESSORES_SQL, self::DEVS_SQL];

    private const COLUNAS_ORDENACAO_SQL = [
        'nome' => self::TITULO_SQL,
        'professor' => self::PROFESSORES_SQL,
        'devs' => self::DEVS_SQL,
    ];

    public const COLUNAS_ORDENAVEIS = ['nome', 'professor', 'devs', 'status'];

    protected $table = 'projetos';

    // Status e quadro ficam de fora: status é calculado pelas etapas e o quadro vem da rota.
    protected $fillable = ['nome', 'nome_app', 'professores_texto', 'professor_cliente', 'aluno_solicitante', 'devs_texto', 'devs_responsaveis',
        'curso_setor_solicitante', 'finalidade', 'finalidade_outro', 'orientador', 'logins_texto', 'hash'];

    protected $attributes = ['status' => 'nao_iniciado', 'professor_cliente' => '{}', 'devs_responsaveis' => '{}', 'logins_cesmac' => '{}'];

    protected function casts(): array
    {
        return ['professor_cliente' => ListaPostgres::class, 'devs_responsaveis' => ListaPostgres::class, 'logins_cesmac' => ListaPostgres::class, 'transferido_em' => 'datetime'];
    }

    // Opções do filtro de finalidade: as da lista + "nenhuma" (finalidade não informada).
    public const FILTRO_SEM_FINALIDADE = 'nenhuma';

    // Valor extra do filtro de status: concluídos ainda sem hash (o balanço). Só para a CITEC (Gate hash).
    public const FILTRO_SEM_HASH = 'concluido_sem_hash';

    public const ROTULO_FILTRO_SEM_HASH = 'Concluídos sem hash';

    protected static function booted(): void
    {
        // O texto livre só faz sentido com "Outro"; trocar a finalidade descarta o que foi digitado.
        static::saving(function (Projeto $projeto) {
            if (! $projeto->ehOutraFinalidade()) {
                $projeto->finalidade_outro = null;
            }
        });

        static::created(fn (Projeto $projeto) => $projeto->criarEtapas());

        // O banco apaga as linhas dos anexos em cascata; os arquivos no disco saem pelo Anexo, depois do commit.
        static::deleting(fn (Projeto $projeto) => $projeto->anexos->each->delete());
    }

    public function quadro(): BelongsTo
    {
        return $this->belongsTo(Quadro::class);
    }

    // Semestre de onde o projeto foi transferido (null = nunca foi).
    public function quadroOrigem(): BelongsTo
    {
        return $this->belongsTo(Quadro::class, 'quadro_origem_id');
    }

    public function etapas(): HasMany
    {
        $ordem = implode(', ', array_map(fn ($nome) => "'{$nome}'", Etapa::NOMES));

        return $this->hasMany(Etapa::class)->orderByRaw("array_position(ARRAY[{$ordem}]::varchar[], etapas.nome)");
    }

    // Publicação nas lojas/web e registro no INPI (aba Publicações, só dos concluídos); null = nada preenchido.
    public function publicacao(): HasOne
    {
        return $this->hasOne(Publicacao::class);
    }

    // Em ordem de chegada.
    public function anexos(): HasMany
    {
        return $this->hasMany(Anexo::class)->orderBy('anexos.created_at')->orderBy('anexos.id');
    }

    // Observações: recados do mais novo ao mais antigo (o banco apaga junto com o projeto).
    public function recados(): HasMany
    {
        return $this->hasMany(Recado::class)->orderByDesc('recados.created_at')->orderByDesc('recados.id');
    }

    // Recado da conta que escreveu (perfil e nome) ou, sem conta (planilha, dados de exemplo), da
    // "Equipe CITEC". O texto é aparado; vazio não vira recado.
    public function adicionarRecado(string $texto, ?Usuario $autor = null): Recado
    {
        $texto = trim($texto);
        if ($texto === '') {
            throw new \InvalidArgumentException('Recado vazio.');
        }

        $recado = new Recado(['texto' => $texto, 'equipe' => $autor?->nomeDaEquipe() ?? Recado::EQUIPE_PADRAO, 'autor' => $autor?->nome ?? Recado::AUTOR_PADRAO]);
        $recado->usuario_id = $autor?->id;

        return $this->recados()->save($recado);
    }

    public function confirmacoesCliente(): HasMany
    {
        return $this->hasMany(ConfirmacaoCliente::class);
    }

    // A cliente confirma (protótipo validado, liberado para apresentação): selo no projeto e recado dela.
    // Confirmar de novo não faz nada (o banco guarda uma de cada tipo). As etapas não mudam.
    public function confirmarPeloCliente(string $tipo, Usuario $cliente): ConfirmacaoCliente
    {
        if (! isset(ConfirmacaoCliente::TIPOS[$tipo])) {
            throw new \InvalidArgumentException("Confirmação desconhecida: {$tipo}");
        }

        return DB::transaction(function () use ($tipo, $cliente) {
            $confirmacao = new ConfirmacaoCliente(['tipo' => $tipo, 'autor' => $cliente->nome]);
            $confirmacao->usuario_id = $cliente->id;
            $confirmacao->projeto_id = $this->id;
            try {
                DB::transaction(fn () => $confirmacao->save()); // savepoint: a repetida não aborta a transação
            } catch (UniqueConstraintViolationException) {
                return $this->confirmacoesCliente()->where('tipo', $tipo)->firstOrFail();
            }
            $recado = ConfirmacaoCliente::TIPOS[$tipo]['recado'];
            if ($tipo === 'prototipo' && $this->passarParaDesenvolvimento()) {
                $recado .= ' '.ConfirmacaoCliente::RECADO_PASSOU_PARA_DESENVOLVIMENTO;
            }
            $this->adicionarRecado($recado, $cliente);

            return $confirmacao;
        });
    }

    // Protótipo validado: o projeto que ainda não chegou em Desenvolvimento (Desenvolvimento e Validação pendentes)
    // vai para lá (Requisitos e Prototipagem concluídas, Desenvolvimento em andamento). Devolve se moveu.
    private function passarParaDesenvolvimento(): bool
    {
        $chegou = $this->etapas()->whereIn('nome', ['desenvolvimento', 'validacao'])->where('estado', '!=', 'pendente')->exists();
        if ($chegou) {
            return false;
        }
        $this->moverPara('desenvolvimento');

        return true;
    }

    // Só a CITEC desfaz (ex.: a cliente confirmou por engano); fica um recado de quem desfez. As etapas ficam.
    public function desfazerConfirmacao(string $tipo, Usuario $quem): void
    {
        DB::transaction(function () use ($tipo, $quem) {
            if ($this->confirmacoesCliente()->where('tipo', $tipo)->delete() > 0) {
                $this->adicionarRecado('Desfez a confirmação do cliente: '.ConfirmacaoCliente::TIPOS[$tipo]['selo'].'.', $quem);
            }
        });
    }

    public function anexarArquivo(UploadedFile $arquivo): Anexo
    {
        $anexo = new Anexo;
        $anexo->projeto_id = $this->id;
        $anexo->guardarArquivo($arquivo);
        $anexo->save();

        return $anexo;
    }

    public function anexarLink(string $url, ?string $nome): Anexo
    {
        $anexo = new Anexo;
        $anexo->projeto_id = $this->id;
        $anexo->definirLink($url, $nome);
        $anexo->save();

        return $anexo;
    }

    // Texto em branco vira null em qualquer atribuição (formulário, create, update).
    public function setAttribute($key, $value)
    {
        if (in_array($key, self::CAMPOS_TEXTO, true) && is_string($value)) {
            $value = trim($value) === '' ? null : trim($value);
        }

        return parent::setAttribute($key, $value);
    }

    // --- Validação (usada pelos formulários; o banco repete as regras essenciais em constraints) ---

    public const MAXIMO_NOME_APP = 120;

    // Com o quadro, o nome do app não pode ser o nome nem o nome do app de outro projeto do semestre, nem o nome
    // ser o nome do app de outro ($projeto é o que está sendo editado): senão a importação não saberia com qual
    // projeto casar a linha. Nome repetido continua permitido, como antes.
    public static function regras(?Quadro $quadro = null, ?Projeto $projeto = null): array
    {
        return [
            'nome' => ['required', 'string', 'max:255',
                ...self::regraLivreNoQuadro($quadro, $projeto, 'nome', ['nome_app'], 'já é o nome do app de outro projeto deste semestre')],
            'nome_app' => ['nullable', 'string', 'max:'.self::MAXIMO_NOME_APP,
                ...self::regraLivreNoQuadro($quadro, $projeto, 'nome_app', ['nome', 'nome_app'], 'já é o nome ou o nome do app de outro projeto deste semestre')],
            'professores_texto' => ['nullable', 'string', function (string $campo, mixed $valor, \Closure $falhar) {
                foreach (self::professoresDoTexto((string) $valor) as $nome) {
                    if (mb_strlen($nome) > 255) {
                        $falhar('tem nome muito longo (máximo de 255 caracteres por pessoa)');

                        return;
                    }
                }
            }],
            'aluno_solicitante' => ['nullable', 'string', 'max:255'],
            'devs_texto' => ['nullable', 'string'],
            'curso_setor_solicitante' => ['nullable', 'string', 'max:255'],
            'finalidade' => ['nullable', Rule::in(self::FINALIDADES)],
            'finalidade_outro' => ['nullable', 'string', 'max:255', 'required_if:finalidade,outro'],
            'orientador' => ['nullable', 'string', 'max:255'],
            'logins_texto' => ['nullable', 'string', 'max:2000', function (string $campo, mixed $valor, \Closure $falhar) {
                if ($invalidos = self::errosNosLogins((string) $valor)) {
                    $falhar('tem login que não é matrícula, usuário nem e-mail @'.Usuario::DOMINIO.': '.implode(', ', $invalidos));
                }
            }],
        ];
    }

    // Sem quadro, nada. O valor que não mudou no projeto editado não é conferido de novo: um conflito antigo (ex.:
    // de antes da regra) não trava a edição do resto do projeto.
    private static function regraLivreNoQuadro(?Quadro $quadro, ?Projeto $projeto, string $campo, array $colunas, string $mensagem): array
    {
        if ($quadro === null) {
            return [];
        }

        return [function (string $atributo, mixed $valor, \Closure $falhar) use ($quadro, $projeto, $campo, $colunas, $mensagem) {
            $mudou = ColunasProjeto::normalizar((string) $valor) !== ColunasProjeto::normalizar($projeto?->getOriginal($campo));
            if ($mudou && self::emUsoNoQuadro($quadro, (string) $valor, $colunas, $projeto?->id)) {
                $falhar($mensagem);
            }
        }];
    }

    // Se o texto (sem diferença de caixa, acento e espaços) está em uma das $colunas ('nome', 'nome_app') de algum
    // projeto do quadro, fora o $ignorarId.
    public static function emUsoNoQuadro(Quadro $quadro, ?string $texto, array $colunas, ?int $ignorarId = null): bool
    {
        $procurado = ColunasProjeto::normalizar($texto);

        return $procurado !== '' && $quadro->projetos()->when($ignorarId, fn ($query) => $query->whereKeyNot($ignorarId))
            ->get($colunas)
            ->contains(fn (Projeto $outro) => collect($colunas)->contains(fn (string $coluna) => ColunasProjeto::normalizar($outro->{$coluna}) === $procurado));
    }

    // Logins do texto que não têm o formato de login CESMAC; [] quando estão todos certos.
    public static function errosNosLogins(?string $texto): array
    {
        return array_values(array_filter(self::loginsDoTexto($texto), fn (string $login) => ! Usuario::loginCesmacValido($login)));
    }

    // Texto livre (separado por vírgula, ponto e vírgula ou quebra de linha) -> logins normalizados (como o
    // login_cesmac da conta), sem repetidos, na ordem digitada. Espaço não separa: um nome digitado no lugar
    // da matrícula ("Paula Reis") fica um item só e é recusado, em vez de virar os logins "paula" e "reis".
    public static function loginsDoTexto(?string $texto): array
    {
        $logins = array_map(fn ($parte) => Usuario::normalizarLoginCesmac($parte), preg_split('/[,;\r\n]+/', (string) $texto));

        return array_values(array_unique(array_filter($logins)));
    }

    public static function mensagens(): array
    {
        return [
            'required' => 'não pode ficar em branco',
            'required_if' => 'não pode ficar em branco',
            'in' => 'não é válida',
            'max' => 'é muito longo (máximo de :max caracteres)',
            'string' => 'não é válido',
        ];
    }

    // Mesma normalização do setAttribute, para validar o que de fato será gravado.
    public static function normalizarEntrada(array $dados): array
    {
        foreach (array_intersect_key($dados, array_flip(self::CAMPOS_TEXTO)) as $campo => $valor) {
            if (is_string($valor)) {
                $dados[$campo] = trim($valor) === '' ? null : trim($valor);
            }
        }

        return $dados;
    }

    // Valida o projeto como está (ex.: antes de marcar "Não finalizado"); [] quando está tudo certo.
    public function errosDeValidacao(): array
    {
        $dados = $this->only(['nome', 'nome_app', 'aluno_solicitante', 'curso_setor_solicitante',
            'finalidade', 'finalidade_outro', 'orientador']);

        return Validator::make($dados, self::regras(), self::mensagens())->errors()->toArray();
    }

    // --- Busca, filtro e ordenação no banco ---

    public function scopeComStatus(Builder $query, ?string $status): void
    {
        if (in_array($status, self::STATUS, true)) {
            $query->where('projetos.status', $status);
        } elseif ($status === self::FILTRO_SEM_HASH) {
            $query->where('projetos.status', 'concluido')->whereNull('projetos.hash');
        }
    }

    // O status do filtro que a conta pode usar: fora da CITEC (Gate hash), "concluídos sem hash" vira nenhum (mostra todos).
    public static function filtroDeStatusPara(?string $status, ?Usuario $usuario): ?string
    {
        return $status === self::FILTRO_SEM_HASH && ! $usuario?->can('hash') ? null : $status;
    }

    public function scopeComFinalidades(Builder $query, ?array $finalidades): void
    {
        $escolhidas = array_values(array_intersect((array) $finalidades, [...self::FINALIDADES, self::FILTRO_SEM_FINALIDADE]));
        if ($escolhidas === []) {
            return;
        }

        $query->where(function (Builder $query) use ($escolhidas) {
            $lista = array_diff($escolhidas, [self::FILTRO_SEM_FINALIDADE]);
            if ($lista !== []) {
                $query->whereIn('projetos.finalidade', $lista);
            }
            if (in_array(self::FILTRO_SEM_FINALIDADE, $escolhidas, true)) {
                $query->orWhereNull('projetos.finalidade');
            }
        });
    }

    // Ignora caixa e acento; %, _ e \ digitados valem como texto literal.
    public function scopeBuscar(Builder $query, ?string $termo): void
    {
        self::ondeAlgumContem($query, self::TEXTO_BUSCAVEL_SQL, $termo);
    }

    // A mesma busca, só no nome do projeto e no nome do app (aba Publicações, que mostra o nome do app como título).
    public function scopeBuscarNoTitulo(Builder $query, ?string $termo): void
    {
        self::ondeAlgumContem($query, ['projetos.nome', 'projetos.nome_app'], $termo);
    }

    // $expressoes: SQL fixo do próprio modelo, nunca vindo do usuário.
    private static function ondeAlgumContem(Builder $query, array $expressoes, ?string $termo): void
    {
        $termo = trim((string) $termo);
        if ($termo === '') {
            return;
        }

        $padrao = '%'.addcslashes($termo, '%_\\').'%';
        $query->where(function (Builder $query) use ($padrao, $expressoes) {
            foreach ($expressoes as $expressao) {
                $query->orWhereRaw("lower(unaccent(coalesce({$expressao}, ''))) LIKE lower(unaccent(?))", [$padrao]);
            }
        });
    }

    // Vazios sempre no fim, empate desempatado por id; coluna/direção inválidas caem em nome asc.
    public function scopeOrdenarPor(Builder $query, ?string $coluna, ?string $direcao): void
    {
        $direcao = $direcao === 'desc' ? 'DESC' : 'ASC';
        $coluna = in_array($coluna, self::COLUNAS_ORDENAVEIS, true) ? $coluna : 'nome';

        if ($coluna === 'status') {
            $ordem = implode(', ', array_map(fn ($status) => "'{$status}'", self::STATUS));
            $expressao = "array_position(ARRAY[{$ordem}]::varchar[], projetos.status)";
        } else {
            $expressao = 'NULLIF(lower(unaccent('.self::COLUNAS_ORDENACAO_SQL[$coluna].")), '') COLLATE \"C\"";
        }

        $query->orderByRaw("{$expressao} {$direcao} NULLS LAST")->orderBy('projetos.id');
    }

    // Pelo título exibido (nome do app ou, sem ele, o nome), sem acento e sem caixa, como as outras colunas.
    public function scopeOrdenarPeloTitulo(Builder $query): void
    {
        $query->orderByRaw('lower(unaccent('.self::TITULO_SQL.')) COLLATE "C"')->orderBy('projetos.id');
    }

    // Chamado sobre uma consulta (ex.: $quadro->projetos()->filtrar(...)).
    public function scopeFiltrar(Builder $query, ?string $q = null, ?string $status = null, ?string $sort = null, ?string $dir = null, ?array $finalidades = null): void
    {
        $query->comStatus($status)->comFinalidades($finalidades)->buscar($q)->ordenarPor($sort, $dir);
    }

    // O que a conta enxerga: Desenvolvedor e Cliente só os projetos com o login CESMAC deles; os outros
    // perfis, todos (o que cada um pode fazer com eles fica nas permissões).
    public function scopeVisiveisPara(Builder $query, Usuario $usuario): void
    {
        if (! $usuario->veSoProjetosLigados()) {
            return;
        }

        $login = Usuario::normalizarLoginCesmac($usuario->login_cesmac);
        if ($login === null) {
            $query->whereRaw('false');

            return;
        }

        $query->whereRaw('projetos.logins_cesmac @> ARRAY[?]::varchar[]', [$login]); // @> usa o índice GIN
    }

    public function visivelPara(Usuario $usuario): bool
    {
        return ! $usuario->veSoProjetosLigados()
            || in_array(Usuario::normalizarLoginCesmac($usuario->login_cesmac), $this->logins_cesmac, true);
    }

    // Quem aparece no modo apresentação (TV): todos menos os "Não finalizado".
    public function scopeApresentavel(Builder $query): void
    {
        $query->where('projetos.status', '!=', 'nao_finalizado');
    }

    // Os cartões do modo apresentação: na ordem padrão do quadro, com as etapas (sem N+1).
    public function scopeNaApresentacao(Builder $query): void
    {
        $query->apresentavel()->ordenarPor('nome', 'asc')->with('etapas');
    }

    // Busca em todos os semestres, mais recente primeiro, com o quadro carregado (sem N+1).
    public static function buscaGeral(?string $q, ?string $status = null): Builder
    {
        return static::query()
            ->select('projetos.*')
            ->join('quadros', 'quadros.id', '=', 'projetos.quadro_id')
            ->with(['quadro', 'quadroOrigem'])
            ->comStatus($status)
            ->buscar($q)
            ->orderByDesc('quadros.semestre')
            ->ordenarPor('nome', 'asc');
    }

    // --- Status calculado pelas etapas ---

    // Todas pendentes = não iniciado; todas concluídas = concluído; qualquer outra mistura = em andamento.
    public function statusPelasEtapas(): string
    {
        // Sempre do banco: a relação já carregada pode estar desatualizada.
        $estados = Etapa::where('projeto_id', $this->id)->pluck('estado')->unique()->values()->all();

        return match ($estados) {
            [], ['pendente'] => 'nao_iniciado',
            ['concluida'] => 'concluido',
            default => 'em_andamento',
        };
    }

    // Chamado quando uma etapa muda. "Não finalizado" é manual e trava o cálculo. Grava só o status,
    // sem validar o resto (dado antigo inválido não trava a etapa). O lock enfileira recálculos
    // simultâneos: cada um vê as etapas que o outro já gravou, e um "Não finalizado" marcado em
    // outra aba não é sobrescrito.
    public function recalcularStatus(): void
    {
        DB::transaction(function () {
            $atual = static::whereKey($this->id)->lockForUpdate()->value('status');
            if ($atual === 'nao_finalizado') {
                $this->status = $atual;
                $this->syncOriginalAttribute('status');

                return;
            }

            $novo = $this->statusPelasEtapas();
            if ($novo !== $atual) {
                static::whereKey($this->id)->update(['status' => $novo, 'updated_at' => Carbon::now()]);
            }
            $this->status = $novo;
            $this->syncOriginalAttribute('status');
        });
    }

    // Arrastar o cartão do projeto na trilha até uma etapa (null = "Concluído"): as anteriores ficam
    // concluídas, a etapa de destino em andamento (mantém "Em revisão"/"Em andamento" se já estava) e as
    // seguintes voltam a pendente. Grava tudo de uma vez e recalcula o status uma vez só.
    public function moverPara(?string $destino): void
    {
        $posicao = $destino === null ? count(Etapa::NOMES) : array_search($destino, Etapa::NOMES, true);
        if ($posicao === false) {
            throw new \InvalidArgumentException("Etapa desconhecida: {$destino}");
        }

        DB::transaction(function () use ($posicao) {
            foreach (Etapa::where('projeto_id', $this->id)->get() as $etapa) {
                $novo = self::estadoAoMover($etapa, $posicao);
                if ($novo !== $etapa->estado) {
                    $etapa->estado = $novo;
                    $etapa->saveQuietly(); // sem o recálculo por etapa: um só no fim
                }
            }
            $this->recalcularStatus();
        });
        $this->unsetRelation('etapas');
    }

    // Nomes das etapas que moverPara($destino) mudaria, na ordem do fluxo (para conferir a permissão antes).
    public function etapasAlteradasAoMover(?string $destino): array
    {
        return array_keys($this->mudancasAoMover($destino));
    }

    // As mesmas, com a troca de cada uma ([etapa => [estado de antes, estado novo]]), para conferir a permissão.
    public function mudancasAoMover(?string $destino): array
    {
        $posicao = $destino === null ? count(Etapa::NOMES) : array_search($destino, Etapa::NOMES, true);
        if ($posicao === false) {
            throw new \InvalidArgumentException("Etapa desconhecida: {$destino}");
        }

        return $this->etapas()->get()
            ->filter(fn (Etapa $etapa) => self::estadoAoMover($etapa, $posicao) !== $etapa->estado)
            ->sortBy(fn (Etapa $etapa) => array_search($etapa->nome, Etapa::NOMES, true))
            ->mapWithKeys(fn (Etapa $etapa) => [$etapa->nome => [$etapa->estado, self::estadoAoMover($etapa, $posicao)]])->all();
    }

    // Antes do destino: concluída; depois: pendente; o destino fica em andamento (ou em revisão, se já estava).
    private static function estadoAoMover(Etapa $etapa, int $posicao): string
    {
        $indice = array_search($etapa->nome, Etapa::NOMES, true);

        return match (true) {
            $indice < $posicao => 'concluida',
            $indice > $posicao => 'pendente',
            in_array($etapa->estado, ['em_andamento', 'em_revisao'], true) => $etapa->estado,
            default => 'em_andamento',
        };
    }

    // Leva o projeto (com etapas, status e observação) para outro semestre, guardando de onde veio.
    public function transferirPara(Quadro $destino): void
    {
        if ($destino->id === $this->quadro_id) {
            throw new \InvalidArgumentException('O projeto já está nesse semestre.');
        }

        $this->quadro_origem_id = $this->quadro_id;
        $this->quadro_id = $destino->id;
        $this->transferido_em = Carbon::now();
        $this->save();
        $this->unsetRelation('quadro');
        $this->unsetRelation('quadroOrigem');
    }

    // Marcado: vira "Não finalizado". Desmarcado: volta ao status calculado pelas etapas.
    public function definirNaoFinalizado(bool $marcado): void
    {
        if ($marcado) {
            $this->status = 'nao_finalizado';
        } elseif ($this->status === 'nao_finalizado') {
            $this->status = $this->statusPelasEtapas();
        }
    }

    private function criarEtapas(): void
    {
        $agora = Carbon::now();
        $linhas = [];
        foreach (Etapa::estadosIniciais($this->status) as $nome => $estado) {
            $linhas[] = ['projeto_id' => $this->id, 'nome' => $nome, 'estado' => $estado, 'created_at' => $agora, 'updated_at' => $agora];
        }
        Etapa::insert($linhas); // sem eventos: não recalcula o status a cada etapa
        $this->unsetRelation('etapas');
    }

    // --- Exibição ---

    protected function devsTexto(): Attribute
    {
        return Attribute::make(
            get: fn () => implode(', ', $this->devs_responsaveis),
            set: fn (?string $texto) => [
                'devs_responsaveis' => (new ListaPostgres)->set($this, 'devs_responsaveis',
                    array_values(array_filter(array_map('trim', explode(',', (string) $texto)), fn ($nome) => $nome !== '')), []),
            ],
        );
    }

    // Vírgula, ponto e vírgula ou quebra de linha separam as pessoas; "Ana e Bia" é um nome só (como na migração).
    // Dentro de parênteses não separa: "Ana (coord., CITEC)" é uma pessoa.
    public static function professoresDoTexto(?string $texto): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+(?![^(]*\))/u', (string) $texto)), fn ($nome) => $nome !== ''));
    }

    protected function professoresTexto(): Attribute
    {
        return Attribute::make(
            get: fn () => implode(', ', $this->professor_cliente),
            set: fn (?string $texto) => [
                'professor_cliente' => (new ListaPostgres)->set($this, 'professor_cliente', self::professoresDoTexto($texto), []),
            ],
        );
    }

    protected function loginsTexto(): Attribute
    {
        return Attribute::make(
            get: fn () => implode(', ', $this->logins_cesmac),
            set: fn (?string $texto) => [
                'logins_cesmac' => (new ListaPostgres)->set($this, 'logins_cesmac', self::loginsDoTexto($texto), []),
            ],
        );
    }

    public static function rotuloDoStatus(?string $status): string
    {
        return self::ROTULOS_STATUS[$status] ?? (string) $status;
    }

    public function rotuloStatus(): string
    {
        return self::rotuloDoStatus($this->status);
    }

    public function ehOutraFinalidade(): bool
    {
        return $this->finalidade === 'outro';
    }

    // Com "Outro", o que a pessoa digitou; senão o rótulo da lista (null se vazio).
    public function rotuloFinalidade(): ?string
    {
        return $this->ehOutraFinalidade() ? $this->finalidade_outro : (self::ROTULOS_FINALIDADE[$this->finalidade] ?? null);
    }

    public function naoFinalizado(): bool
    {
        return $this->status === 'nao_finalizado';
    }

    // Primeira etapa ainda não concluída, na ordem do fluxo (coluna do kanban, janela do projeto, PDF); null = todas concluídas.
    public function etapaAtual(): ?Etapa
    {
        return $this->etapas->first(fn (Etapa $etapa) => ! $etapa->concluida());
    }

    // Conta nas etapas carregadas (sem consulta extra quando já vieram junto).
    public function etapasConcluidas(): int
    {
        return $this->etapas->filter->concluida()->count();
    }
}
