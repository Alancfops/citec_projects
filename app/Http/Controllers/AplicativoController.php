<?php

namespace App\Http\Controllers;

use App\Http\Resources\AplicativoResource;
use App\Models\FotoHub;
use App\Models\Projeto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// API pública (só leitura) do Hub de Aplicativos: o software registrado com logo e fotos (Projeto::noHub).
class AplicativoController extends Controller
{
    private const POR_PAGINA = 24;

    private const RELACOES = ['registroSoftware', 'quadro', 'fotosHub'];

    // ?q= texto, ?curso= (sem caixa/acento), ?formacao= chave da finalidade, ?ordem=recente|nome, ?page=.
    public function index(Request $request): AnonymousResourceCollection
    {
        // Parâmetro em formato errado (ex.: ?q[]=) é 422, não um erro no servidor.
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'curso' => ['nullable', 'string', 'max:255'],
            'formacao' => ['nullable', 'string', 'max:255'],
            'ordem' => ['nullable', 'string', 'max:255'],
        ]);
        $formacao = $request->string('formacao')->trim()->toString();

        $aplicativos = Projeto::noHub()
            ->comRegistroSoftware()
            ->with(self::RELACOES)
            ->buscarNoHub($request->string('q')->toString())
            ->doCurso($request->string('curso')->toString())
            ->when($formacao !== '', fn ($query) => $query->where('projetos.finalidade', $formacao))
            ->ordenarNoHub($request->string('ordem')->toString())
            ->paginate(self::POR_PAGINA)
            ->withQueryString();

        return AplicativoResource::collection($aplicativos);
    }

    // Opções dos filtros do site: só o que aparece no Hub.
    public function filtros(): JsonResponse
    {
        // Mesmo curso digitado de jeitos diferentes ("Marketing", " marketing ") vira uma opção só.
        $cursos = Projeto::noHub()
            ->whereRaw("trim(projetos.curso_setor_solicitante) <> ''")
            ->selectRaw('min(trim(projetos.curso_setor_solicitante) COLLATE "C") AS curso')
            ->groupByRaw('lower(unaccent(trim(projetos.curso_setor_solicitante)))')
            ->orderByRaw('lower(unaccent(trim(projetos.curso_setor_solicitante))) COLLATE "C"')
            ->pluck('curso');

        $presentes = Projeto::noHub()->whereNotNull('projetos.finalidade')->distinct()->pluck('projetos.finalidade')->all();
        $formacoes = array_values(array_map(
            fn (string $chave) => ['chave' => $chave, 'rotulo' => Projeto::ROTULOS_FINALIDADE[$chave]],
            array_intersect(Projeto::FINALIDADES, $presentes),
        ));

        return response()->json(['cursos' => $cursos, 'formacoes' => $formacoes]);
    }

    public function show(int $aplicativo): AplicativoResource
    {
        return new AplicativoResource(Projeto::noHub()->with(self::RELACOES)->findOrFail($aplicativo));
    }

    // A imagem da logo ou da galeria, só enquanto o projeto está no Hub. Trocar a logo cria outra foto (outro
    // endereço), por isso o cache do navegador não segura a antiga.
    public function foto(FotoHub $foto): StreamedResponse
    {
        abort_unless(Projeto::noHub()->whereKey($foto->projeto_id)->exists(), 404);

        return self::imagem($foto, 'public, max-age=86400');
    }

    // O nosniff impede o navegador de tratar o arquivo como outra coisa (ex.: HTML) pelo conteúdo.
    public static function imagem(FotoHub $foto, string $cache): StreamedResponse
    {
        abort_unless(Storage::disk(FotoHub::DISCO)->exists($foto->caminho), 404);

        return Storage::disk(FotoHub::DISCO)->response($foto->caminho, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cache,
        ]);
    }
}
