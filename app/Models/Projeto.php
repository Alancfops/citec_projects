<?php

namespace App\Models;

use App\Casts\ListaPostgres;
use App\Registro\CruzamentoAutores;
use App\Registro\FormularioLido;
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
use Illuminate\Support\Facades\Storage;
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
        'uso_interno' => 'Uso interno',
        'outro' => 'Outro',
    ];

    public const FINALIDADES = ['tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'uso_interno', 'outro'];

    // Registro de software (área "Acompanhar publicação"): o projeto concluído passa por estas etapas,
    // na ordem; "registrado" é o fim (certificado emitido pelo INPI).
    public const ROTULOS_ETAPA_REGISTRO = [
        'envio_documentacao' => 'Envio da documentação',
        'analise_documentacao' => 'Análise da documentação e pagamento',
        'confirmacao_inpi' => 'Confirmação INPI',
        'analise_inpi' => 'Análise do INPI',
        'registrado' => 'Registrado',
    ];

    public const ETAPAS_REGISTRO = ['envio_documentacao', 'analise_documentacao', 'confirmacao_inpi', 'analise_inpi', 'registrado'];

    public const CAMPOS_TEXTO = ['nome', 'professor_cliente', 'aluno_solicitante', 'curso_setor_solicitante',
        'finalidade', 'finalidade_outro', 'orientador'];

    // Expressões SQL fixas (nada vindo do usuário): texto sem acento e em minúsculas, para busca e ordenação.
    private const DEVS_SQL = "array_to_string(projetos.devs_responsaveis, ', ')";

    private const TEXTO_BUSCAVEL_SQL = ['projetos.nome', 'projetos.professor_cliente', self::DEVS_SQL];

    private const COLUNAS_ORDENACAO_SQL = [
        'nome' => 'projetos.nome',
        'professor' => 'projetos.professor_cliente',
        'devs' => self::DEVS_SQL,
    ];

    public const COLUNAS_ORDENAVEIS = ['nome', 'professor', 'devs', 'status'];

    protected $table = 'projetos';

    // Status e quadro ficam de fora: status é calculado pelas etapas e o quadro vem da rota.
    protected $fillable = ['nome', 'professor_cliente', 'aluno_solicitante', 'devs_texto', 'devs_responsaveis',
        'curso_setor_solicitante', 'finalidade', 'finalidade_outro', 'orientador', 'logins_texto'];

    protected $attributes = ['status' => 'nao_iniciado', 'devs_responsaveis' => '{}', 'logins_cesmac' => '{}'];

    protected function casts(): array
    {
        return ['devs_responsaveis' => ListaPostgres::class, 'logins_cesmac' => ListaPostgres::class, 'transferido_em' => 'datetime'];
    }

    // Opções do filtro de finalidade: as da lista + "nenhuma" (finalidade não informada).
    public const FILTRO_SEM_FINALIDADE = 'nenhuma';

    protected static function booted(): void
    {
        // O texto livre só faz sentido com "Outro"; trocar a finalidade descarta o que foi digitado.
        static::saving(function (Projeto $projeto) {
            if (! $projeto->ehOutraFinalidade()) {
                $projeto->finalidade_outro = null;
            }
        });

        static::created(fn (Projeto $projeto) => $projeto->criarEtapas());

        // O banco apaga as linhas dos anexos e das fotos em cascata; os arquivos no disco saem aqui.
        static::deleting(function (Projeto $projeto) {
            $projeto->anexos->each->delete();
            $projeto->fotosHub->each->delete();
        });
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
            $this->adicionarRecado(ConfirmacaoCliente::TIPOS[$tipo]['recado'], $cliente);

            return $confirmacao;
        });
    }

    // Só a CITEC desfaz (ex.: a cliente confirmou por engano); fica um recado de quem desfez.
    public function desfazerConfirmacao(string $tipo, Usuario $quem): void
    {
        DB::transaction(function () use ($tipo, $quem) {
            if ($this->confirmacoesCliente()->where('tipo', $tipo)->delete() > 0) {
                $this->adicionarRecado('Desfez a confirmação do cliente: '.ConfirmacaoCliente::TIPOS[$tipo]['selo'].'.', $quem);
            }
        });
    }

    // O formulário de registro de software confirmado (null = nenhum enviado).
    public function registroSoftware(): HasOne
    {
        return $this->hasOne(RegistroSoftware::class);
    }

    // Confirma o formulário de registro lido: guarda os dados e os autores, troca o nome curto dos devs
    // que casaram pelo nome completo do formulário e guarda o .docx como anexo (no lugar do anterior).
    // null, sem gravar nada, se o projeto foi excluído ou deixou de estar concluído.
    public function aplicarFormularioRegistro(FormularioLido $lido, UploadedFile $arquivo): ?RegistroSoftware
    {
        // O arquivo novo vai para o disco antes; o antigo só sai depois do commit. Se a gravação falhar,
        // o novo é apagado e o anexo anterior continua inteiro.
        $novo = new Anexo;
        $novo->projeto_id = $this->id;
        $novo->guardarArquivo($arquivo);
        try {
            [$registro, $caminhoAntigo] = DB::transaction(function () use ($lido, $novo) {
                // Trava o projeto: duas confirmações ao mesmo tempo esbarrariam no unique(projeto_id). A
                // segunda espera, acha o registro da primeira e o substitui, cruzando com os devs já trocados.
                // Com a trava, confere de novo se ele existe e está concluído (a tela conferiu antes).
                $travado = static::whereKey($this->id)->lockForUpdate()->first();
                if ($travado?->status !== 'concluido') {
                    return [null, null];
                }
                $this->devs_responsaveis = $travado->devs_responsaveis;
                $cruzamento = (new CruzamentoAutores)->cruzar($this->devs_responsaveis, $lido->autores);
                $this->devs_responsaveis = array_map(fn ($dev) => $cruzamento['trocas'][$dev] ?? $dev, $this->devs_responsaveis);
                $this->saveQuietly();

                $registro = $this->registroSoftware()->firstOrNew();
                $antigo = $registro->anexo;
                $novo->save();
                $registro->fill([...$lido->dados, 'autores' => $cruzamento['autores']]);
                $registro->anexo()->associate($novo);
                $registro->save();
                $antigo?->deleteQuietly(); // sem o evento que apaga o arquivo: ele sai depois do commit

                return [$registro, $antigo?->caminho];
            });
        } catch (\Throwable $erro) {
            Storage::disk(Anexo::DISCO)->delete($novo->caminho);
            throw $erro;
        }
        if ($registro === null) {
            Storage::disk(Anexo::DISCO)->delete($novo->caminho);

            return null;
        }
        if ($caminhoAntigo) {
            Storage::disk(Anexo::DISCO)->delete($caminhoAntigo);
        }
        $this->unsetRelation('registroSoftware')->unsetRelation('anexos');

        return $registro;
    }

    public function anexarArquivo(UploadedFile $arquivo): Anexo
    {
        $anexo = new Anexo;
        $anexo->projeto_id = $this->id;
        $anexo->guardarArquivo($arquivo);
        $anexo->save();

        return $anexo;
    }

    // --- Certificado de registro do INPI ---

    // Um anexo comum do projeto (aparece também na lista de anexos); null = ainda não enviado.
    public function certificado(): BelongsTo
    {
        return $this->belongsTo(Anexo::class, 'certificado_anexo_id');
    }

    // Primeiro envio: cria o anexo e aponta o projeto para ele. Depois: troca o arquivo no mesmo anexo
    // (o antigo sai do disco), como o "Substituir" da lista de anexos. Grava só a coluna do certificado.
    public function guardarCertificado(UploadedFile $arquivo): Anexo
    {
        $caminhoNovo = null;
        try {
            $certificado = DB::transaction(function () use ($arquivo, &$caminhoNovo) {
                // Trava o projeto e lê o certificado do banco: dois envios ao mesmo tempo (ou uma instância
                // carregada antes do primeiro envio) trocam o mesmo anexo em vez de criar dois.
                $atualId = static::whereKey($this->id)->lockForUpdate()->value('certificado_anexo_id');
                $atual = $atualId ? Anexo::find($atualId) : null;
                if ($atual?->ehArquivo()) {
                    $atual->substituirArquivo($arquivo);

                    return $atual;
                }

                $anexo = new Anexo;
                $anexo->projeto_id = $this->id;
                $anexo->guardarArquivo($arquivo);
                $caminhoNovo = $anexo->caminho;
                $anexo->save();
                static::whereKey($this->id)->update(['certificado_anexo_id' => $anexo->id]);

                return $anexo;
            });
        } catch (\Throwable $erro) {
            if ($caminhoNovo) {
                Storage::disk(Anexo::DISCO)->delete($caminhoNovo); // não deixa o arquivo solto no disco
            }
            throw $erro;
        }

        $this->certificado_anexo_id = $certificado->id;
        $this->syncOriginalAttribute('certificado_anexo_id');
        $this->setRelation('certificado', $certificado)->unsetRelation('anexos');

        return $certificado;
    }

    public function anexarLink(string $url, ?string $nome): Anexo
    {
        $anexo = new Anexo;
        $anexo->projeto_id = $this->id;
        $anexo->definirLink($url, $nome);
        $anexo->save();

        return $anexo;
    }

    // --- Fotos do Hub de Aplicativos ---

    // Logo e galeria juntas, em ordem de chegada (a API separa as duas sem outra consulta).
    public function fotosHub(): HasMany
    {
        return $this->hasMany(FotoHub::class)->orderBy('fotos_hub.created_at')->orderBy('fotos_hub.id');
    }

    public function galeriaHub(): HasMany
    {
        return $this->fotosHub()->where('fotos_hub.logo', false);
    }

    public function logoHub(): HasOne
    {
        return $this->hasOne(FotoHub::class)->where('fotos_hub.logo', true);
    }

    // Print novo na galeria; com a galeria cheia, \DomainException e nada fica no disco.
    public function enviarFotoHub(UploadedFile $arquivo): FotoHub
    {
        $foto = FotoHub::guardar($this, $arquivo, logo: false);
        try {
            DB::transaction(function () use ($foto) {
                static::whereKey($this->id)->lockForUpdate()->first(); // envios simultâneos não passam do limite
                if ($this->galeriaHub()->count() >= FotoHub::MAXIMO_GALERIA) {
                    throw new \DomainException('A galeria já tem '.FotoHub::MAXIMO_GALERIA.' fotos.');
                }
                $foto->save();
            });
        } catch (\Throwable $erro) {
            Storage::disk(FotoHub::DISCO)->delete($foto->caminho);
            throw $erro;
        }
        $this->unsetRelation('fotosHub');

        return $foto;
    }

    // A logo nova entra no lugar da anterior. A linha antiga sai antes da nova (índice único de uma logo
    // por projeto) na mesma transação; o arquivo antigo só sai depois do commit, e o novo, se der erro.
    public function trocarLogoHub(UploadedFile $arquivo): FotoHub
    {
        $nova = FotoHub::guardar($this, $arquivo, logo: true);
        try {
            $antiga = DB::transaction(function () use ($nova) {
                static::whereKey($this->id)->lockForUpdate()->first(); // duas trocas ao mesmo tempo: uma espera a outra
                $antiga = $this->logoHub()->first();
                $antiga?->deleteQuietly(); // sem o evento que apaga o arquivo
                $nova->save();

                return $antiga;
            });
        } catch (\Throwable $erro) {
            Storage::disk(FotoHub::DISCO)->delete($nova->caminho);
            throw $erro;
        }
        if ($antiga) {
            Storage::disk(FotoHub::DISCO)->delete($antiga->caminho);
        }
        $this->unsetRelation('logoHub')->unsetRelation('fotosHub');

        return $nova;
    }

    // O que a API do Hub mostra: software registrado, com logo e ao menos uma foto na galeria.
    public function scopeNoHub(Builder $query): void
    {
        $query->registrado()->whereHas('logoHub')->whereHas('galeriaHub');
    }

    public function estaNoHub(): bool
    {
        return static::noHub()->whereKey($this->id)->exists();
    }

    // Nome mostrado no Hub (SQL): o do formulário de registro, se preenchido; senão o do projeto. Pede o
    // join com registros_software (ver comRegistroSoftware).
    private const NOME_NO_HUB_SQL = "coalesce(nullif(trim(registros_software.nome_software), ''), projetos.nome)";

    // Junta o formulário de registro (um por projeto) para buscar e ordenar pelo nome mostrado no Hub.
    public function scopeComRegistroSoftware(Builder $query): void
    {
        $query->select('projetos.*')->leftJoin('registros_software', 'registros_software.projeto_id', '=', 'projetos.id');
    }

    // Busca do Hub: a de sempre (scopeBuscar) mais o nome mostrado. Pede comRegistroSoftware.
    public function scopeBuscarNoHub(Builder $query, ?string $termo): void
    {
        $termo = trim((string) $termo);
        if ($termo === '') {
            return;
        }

        $padrao = '%'.addcslashes($termo, '%_\\').'%';
        $query->where(fn (Builder $query) => $query->buscar($termo)
            ->orWhereRaw("lower(unaccent(coalesce(registros_software.nome_software, ''))) LIKE lower(unaccent(?))", [$padrao]));
    }

    // Curso digitado à mão: compara aparado, sem caixa e sem acento.
    public function scopeDoCurso(Builder $query, ?string $curso): void
    {
        if (trim((string) $curso) !== '') {
            $query->whereRaw('lower(unaccent(trim(projetos.curso_setor_solicitante))) = lower(unaccent(trim(?)))', [$curso]);
        }
    }

    // "nome": pelo nome mostrado; qualquer outra coisa: publicação mais recente primeiro (sem data no fim).
    // Pede comRegistroSoftware.
    public function scopeOrdenarNoHub(Builder $query, ?string $ordem): void
    {
        if ($ordem === 'nome') {
            $query->orderByRaw('lower(unaccent('.self::NOME_NO_HUB_SQL.')) COLLATE "C"');
        } else {
            $query->orderByRaw('registros_software.data_publicacao DESC NULLS LAST');
        }
        $query->orderByDesc('projetos.id');
    }

    // Com o registroSoftware carregado (sem consulta extra na listagem da API).
    public function nomeNoHub(): string
    {
        return filled($this->registroSoftware?->nome_software) ? trim($this->registroSoftware->nome_software) : $this->nome;
    }

    // Ano da publicação do formulário de registro ou, sem ele, o do semestre do projeto ("2026.2" -> 2026).
    public function anoNoHub(): int
    {
        return $this->registroSoftware?->data_publicacao?->year ?? (int) explode('.', $this->quadro->semestre)[0];
    }

    // Formação no Hub: como rotuloFinalidade, mas "Outro" sem o texto digitado fica "Outro".
    public function formacaoNoHub(): ?string
    {
        return $this->rotuloFinalidade() ?? self::ROTULOS_FINALIDADE[$this->finalidade] ?? null;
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

    public static function regras(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'professor_cliente' => ['nullable', 'string', 'max:255'],
            'aluno_solicitante' => ['nullable', 'string', 'max:255'],
            'devs_texto' => ['nullable', 'string'],
            'curso_setor_solicitante' => ['nullable', 'string', 'max:255'],
            'finalidade' => ['nullable', Rule::in(self::FINALIDADES)],
            'finalidade_outro' => ['nullable', 'string', 'max:255', 'required_if:finalidade,outro'],
            'orientador' => ['nullable', 'string', 'max:255'],
            'logins_texto' => ['nullable', 'string', 'max:2000', function (string $campo, mixed $valor, \Closure $falhar) {
                if ($invalidos = self::errosNosLogins((string) $valor)) {
                    $falhar('tem login que não é matrícula nem usuário CESMAC: '.implode(', ', $invalidos));
                }
            }],
        ];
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
        $dados = $this->only(['nome', 'professor_cliente', 'aluno_solicitante', 'curso_setor_solicitante',
            'finalidade', 'finalidade_outro', 'orientador']);

        return Validator::make($dados, self::regras(), self::mensagens())->errors()->toArray();
    }

    // --- Busca, filtro e ordenação no banco ---

    public function scopeComStatus(Builder $query, ?string $status): void
    {
        if (in_array($status, self::STATUS, true)) {
            $query->where('projetos.status', $status);
        }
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
        $termo = trim((string) $termo);
        if ($termo === '') {
            return;
        }

        $padrao = '%'.addcslashes($termo, '%_\\').'%';
        $query->where(function (Builder $query) use ($padrao) {
            foreach (self::TEXTO_BUSCAVEL_SQL as $expressao) {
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

    // Software com o registro no INPI concluído (última etapa do registro).
    public function scopeRegistrado(Builder $query): void
    {
        $query->emRegistro()->where('projetos.etapa_registro', 'registrado');
    }

    // Registro de software: só os concluídos. Quem for reaberto sai e volta na mesma etapa ao concluir de novo.
    public function scopeEmRegistro(Builder $query): void
    {
        $query->where('projetos.status', 'concluido');
    }

    // No registro e ainda não registrado (o número no item "Registro de software" do menu).
    public function scopePendenteDeRegistro(Builder $query): void
    {
        $query->emRegistro()->where(fn (Builder $query) => $query->whereNull('projetos.etapa_registro')
            ->orWhere('projetos.etapa_registro', '!=', 'registrado'));
    }

    // Etapa vazia conta como a primeira; etapa desconhecida não filtra.
    public function scopeNaEtapaDoRegistro(Builder $query, ?string $etapa): void
    {
        if (! in_array($etapa, self::ETAPAS_REGISTRO, true)) {
            return;
        }

        $query->where(function (Builder $query) use ($etapa) {
            $query->where('projetos.etapa_registro', $etapa);
            if ($etapa === self::ETAPAS_REGISTRO[0]) {
                $query->orWhereNull('projetos.etapa_registro');
            }
        });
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
        $posicao = $destino === null ? count(Etapa::NOMES) : array_search($destino, Etapa::NOMES, true);
        if ($posicao === false) {
            throw new \InvalidArgumentException("Etapa desconhecida: {$destino}");
        }

        return $this->etapas()->get()
            ->filter(fn (Etapa $etapa) => self::estadoAoMover($etapa, $posicao) !== $etapa->estado)
            ->sortBy(fn (Etapa $etapa) => array_search($etapa->nome, Etapa::NOMES, true))
            ->pluck('nome')->values()->all();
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

    // Arrastar o cartão no quadro do registro (ou escolher a etapa na tabela). Só vale para concluídos.
    public function moverRegistroPara(string $etapa): void
    {
        if (! in_array($etapa, self::ETAPAS_REGISTRO, true)) {
            throw new \InvalidArgumentException("Etapa de registro desconhecida: {$etapa}");
        }
        if ($this->status !== 'concluido') {
            throw new \InvalidArgumentException('Só projetos concluídos entram no registro.');
        }

        $this->etapa_registro = $etapa;
        $this->save();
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
        Etapa::insert($linhas); // sem eventos: não recalcula o status 5 vezes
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

    public function etapaRegistro(): string
    {
        return $this->etapa_registro ?? self::ETAPAS_REGISTRO[0];
    }

    // Fase do registro na janela do projeto: null antes da conclusão (o registro ainda não começou).
    public function faseRegistroAtual(): ?string
    {
        return $this->status === 'concluido' ? $this->etapaRegistro() : null;
    }

    public function rotuloEtapaRegistro(): string
    {
        return self::ROTULOS_ETAPA_REGISTRO[$this->etapaRegistro()];
    }

    // 1 a 5, para o progresso do cartão.
    public function posicaoNoRegistro(): int
    {
        return array_search($this->etapaRegistro(), self::ETAPAS_REGISTRO, true) + 1;
    }

    public function registrado(): bool
    {
        return $this->etapaRegistro() === 'registrado';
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
