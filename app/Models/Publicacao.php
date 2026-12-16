<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

// Como o projeto concluído foi publicado (Android, iOS, Web) e em que pé está o registro no INPI. 1:1 com o
// projeto; a linha só nasce quando alguém salva algo. Se o projeto deixa de estar concluído, a linha fica
// guardada e volta a aparecer quando ele concluir de novo.
class Publicacao extends Model
{
    public const PLATAFORMAS = ['android' => 'Android', 'ios' => 'iOS', 'web' => 'Web'];

    public const SITUACOES = [
        'sim' => 'Sim',
        'nao' => 'Não',
        'nao_publicavel' => 'Não publicável',
        'abandonado' => 'Abandonado ou sem dados',
        'suspenso' => 'Suspenso',
        'doado' => 'Doado',
        'aguardando_teste' => 'Aguardando teste',
        'recusado' => 'Recusado',
        'incompativel' => 'Incompatível',
    ];

    // Situações que pedem motivo (opcional); nas outras o motivo é apagado ao salvar.
    public const COM_MOTIVO = ['recusado', 'incompativel'];

    public const REGISTROS = [
        'solicitado' => 'Solicitado',
        'registrado' => 'Registrado',
        'nao_registravel' => 'Não registrável',
    ];

    public const MAXIMO_MOTIVO = 255;

    public const MAXIMO_NUMERO = 50;

    // Os campos do formulário da aba, na ordem da tela.
    public const CAMPOS = ['android', 'android_motivo', 'ios', 'ios_motivo', 'web', 'web_motivo', 'registro', 'registro_numero'];

    protected $table = 'publicacoes';

    // projeto_id fica de fora: a linha nasce pela relação do projeto.
    protected $fillable = self::CAMPOS;

    protected static function booted(): void
    {
        // Motivo só com Recusado/Incompatível e número só com Registrado, qualquer que seja a origem do save.
        static::saving(function (Publicacao $publicacao) {
            $publicacao->fill(static::normalizar($publicacao->only(self::CAMPOS)));
        });
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Os projetos da aba: só os concluídos, de todos os semestres (ou do quadro escolhido), com a busca no nome e
    // no nome do app; semestre mais recente primeiro, depois o título exibido (nome do app ou nome). Já carrega a publicação e o quadro.
    public static function projetosConcluidos(?Quadro $quadro = null, ?string $busca = null): Builder
    {
        return Projeto::query()
            ->select('projetos.*')
            ->join('quadros', 'quadros.id', '=', 'projetos.quadro_id')
            ->with(['publicacao', 'quadro'])
            ->where('projetos.status', 'concluido')
            ->when($quadro !== null, fn (Builder $consulta) => $consulta->where('projetos.quadro_id', $quadro->id))
            ->buscarNoTitulo($busca)
            ->orderByDesc('quadros.semestre')
            ->ordenarPeloTitulo();
    }

    // O filtro de semestre da aba e da exportação é o id do quadro; vazio, inválido ou inexistente = todos.
    public static function quadroDoFiltro(?string $semestre): ?Quadro
    {
        return ctype_digit((string) $semestre) ? Quadro::find((int) $semestre) : null;
    }

    // Texto aparado (vazio = nulo); apaga o motivo e o número quando a situação não os pede.
    public static function normalizar(array $dados): array
    {
        $dados = array_map(fn ($valor) => is_string($valor) && trim($valor) !== '' ? trim($valor) : (is_string($valor) ? null : $valor), $dados);

        foreach (array_keys(self::PLATAFORMAS) as $plataforma) {
            if (array_key_exists($plataforma, $dados) && ! in_array($dados[$plataforma], self::COM_MOTIVO, true)) {
                $dados["{$plataforma}_motivo"] = null;
            }
        }
        if (array_key_exists('registro', $dados) && $dados['registro'] !== 'registrado') {
            $dados['registro_numero'] = null;
        }

        return $dados;
    }

    // $prefixo: o caminho dos campos no componente (ex.: 'form.').
    public static function regras(string $prefixo = ''): array
    {
        $regras = [];
        foreach (array_keys(self::PLATAFORMAS) as $plataforma) {
            $regras[$prefixo.$plataforma] = ['nullable', 'string', Rule::in(array_keys(self::SITUACOES))];
            $regras[$prefixo."{$plataforma}_motivo"] = ['nullable', 'string', 'max:'.self::MAXIMO_MOTIVO];
        }
        $regras[$prefixo.'registro'] = ['nullable', 'string', Rule::in(array_keys(self::REGISTROS))];
        $regras[$prefixo.'registro_numero'] = ['nullable', 'string', 'max:'.self::MAXIMO_NUMERO, "required_if:{$prefixo}registro,registrado"];

        return $regras;
    }

    public static function mensagens(string $prefixo = ''): array
    {
        $mensagens = [];
        foreach (array_keys(self::PLATAFORMAS) as $plataforma) {
            $mensagens[$prefixo.$plataforma.'.in'] = 'escolha uma situação da lista';
            $mensagens[$prefixo."{$plataforma}_motivo.max"] = 'deve ter no máximo '.self::MAXIMO_MOTIVO.' caracteres';
        }

        return [
            ...$mensagens,
            $prefixo.'registro.in' => 'escolha uma situação da lista',
            $prefixo.'registro_numero.required_if' => 'informe o número do registro',
            $prefixo.'registro_numero.max' => 'deve ter no máximo '.self::MAXIMO_NUMERO.' caracteres',
        ];
    }

    // Rótulo curto da situação ('android', 'ios', 'web' ou 'registro'); null = em branco.
    public function rotulo(string $campo): ?string
    {
        $valor = $this->getAttribute($campo);

        return $valor === null ? null : ($campo === 'registro' ? self::REGISTROS : self::SITUACOES)[$valor] ?? null;
    }

    // Para a exportação: "Recusado (motivo)" nas situações com motivo; no registro, o número quando registrado.
    public function rotuloCompleto(string $campo): ?string
    {
        if ($campo === 'registro') {
            return $this->registro === 'registrado' ? $this->registro_numero : $this->rotulo('registro');
        }

        $rotulo = $this->rotulo($campo);
        $motivo = $this->getAttribute("{$campo}_motivo");

        return $rotulo !== null && filled($motivo) ? "{$rotulo} ({$motivo})" : $rotulo;
    }
}
