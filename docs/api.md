# API do Hub de Aplicativos

> **Fora da primeira versão (04/12/2026).** A API saiu junto com o registro de software e está guardada na branch `feat/registro`. Este documento descreve como ela funciona lá.

API pública, **só de leitura**, que o site do **Hub de Aplicativos** usa para mostrar os softwares desenvolvidos no CITEC. Ela devolve os dados em JSON e as imagens (logo e prints) direto pelo endereço da foto.

- **Endereço base:** `https://<servidor-do-gerenciador>/api/aplicativos`. Em desenvolvimento: `http://localhost:3001/api/aplicativos`.
- **Sem login, sem token.** Nenhuma rota pede autenticação.
- **CORS liberado** (`Access-Control-Allow-Origin: *`): o site do Hub pode chamar a API direto do navegador, de qualquer domínio.
- **Só `GET`.** Nada na API altera dados.

## O que aparece no Hub

Um projeto só aparece na API quando cumpre **as três** condições:

1. o **registro de software no INPI foi concluído**: o projeto está concluído e na etapa "Registrado" do registro;
2. tem **logo**;
3. tem **ao menos uma foto** na galeria.

Logo e fotos são enviadas pela equipe do CITEC, na janela do projeto, na seção "Fotos do Hub de Aplicativos". Se o projeto perder qualquer uma das três condições (por exemplo, a logo é removida ou o projeto é reaberto), ele **some da API e as imagens dele deixam de abrir** (passam a dar 404).

## Rotas

| Método | Rota | O que devolve |
|---|---|---|
| `GET` | `/api/aplicativos` | Lista paginada dos aplicativos, com busca, filtros e ordem |
| `GET` | `/api/aplicativos/filtros` | Cursos e formações que existem no Hub (para montar os filtros) |
| `GET` | `/api/aplicativos/{id}` | Um aplicativo (página de detalhe) |
| `GET` | `/api/aplicativos/fotos/{id}` | A imagem (logo ou print). Os endereços já vêm prontos no JSON |

---

### `GET /api/aplicativos`

Lista os aplicativos do Hub, **24 por página**.

**Parâmetros (todos opcionais, na query string):**

| Parâmetro | Exemplo | O que faz |
|---|---|---|
| `q` | `?q=odonto` | Busca por texto no nome do aplicativo, no nome do projeto, no professor e nos desenvolvedores. Ignora maiúsculas e acentos. |
| `curso` | `?curso=Medicina` | Só os aplicativos daquele curso. Ignora maiúsculas, acentos e espaços nas pontas. Use um valor de `/filtros`. |
| `formacao` | `?formacao=mestrado` | Só daquela formação. Use a **chave** (`chave`) de `/filtros`: `tcc`, `mestrado`, `doutorado`, `pos_graduacao`, `uso_interno`, `outro`. Chave desconhecida devolve lista vazia. |
| `ordem` | `?ordem=nome` | `recente` (padrão): publicação mais recente primeiro, sem data no fim. `nome`: ordem alfabética pelo nome mostrado. Valor desconhecido usa `recente`. |
| `page` | `?page=2` | Página da lista (começa em 1). |

Os parâmetros se combinam: `?q=app&curso=Medicina&formacao=mestrado&ordem=nome&page=1`.

**Resposta `200`:**

```json
{
  "data": [
    {
      "id": 15,
      "nome": "Identifica",
      "formacao": "Mestrado",
      "curso": "Medicina",
      "professor": "Profa. Maria Lima",
      "aluno": "Carla Dias",
      "desenvolvedores": ["Bia Rocha", "Caio Melo"],
      "ano_publicacao": 2025,
      "sobre": "Reconhece rostos em fotos.",
      "logo": "https://<servidor>/api/aplicativos/fotos/1",
      "galeria": [
        "https://<servidor>/api/aplicativos/fotos/2",
        "https://<servidor>/api/aplicativos/fotos/3"
      ]
    }
  ],
  "links": {
    "first": "https://<servidor>/api/aplicativos?page=1",
    "last": "https://<servidor>/api/aplicativos?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 24,
    "from": 1,
    "to": 1,
    "total": 1,
    "path": "https://<servidor>/api/aplicativos",
    "links": ["..."]
  }
}
```

- Para paginar, use `links.next` e `links.prev`, que já trazem os filtros aplicados, ou `meta.current_page`, `meta.last_page` e `meta.total`.
- Sem resultado, `data` vem como `[]` e `meta.total` como `0`.
- Ignore `meta.links`: é a lista de botões de página do Laravel, e os rótulos não são traduzidos.

### `GET /api/aplicativos/filtros`

As opções para os menus "Curso" e "Formação". Traz **só o que existe no Hub**, então nenhum filtro fica sem resultado.

**Resposta `200`:**

```json
{
  "cursos": ["Enfermagem", "Medicina", "Odontologia"],
  "formacoes": [
    { "chave": "tcc", "rotulo": "TCC" },
    { "chave": "mestrado", "rotulo": "Mestrado" }
  ]
}
```

- `cursos` estão em ordem alfabética. O curso é digitado à mão no gerenciador, então grafias parecidas ("Marketing", " marketing ") viram uma opção só. Mande o texto como veio em `?curso=`.
- Em `formacoes`, mostre o `rotulo` e mande a `chave` em `?formacao=`.

### `GET /api/aplicativos/{id}`

Um aplicativo, para a página de detalhe. O `id` é o mesmo da lista.

**Resposta `200`:** o mesmo formato de um item da lista, dentro de `data`:

```json
{ "data": { "id": 15, "nome": "Identifica", "...": "..." } }
```

**Resposta `404`:** o aplicativo não existe ou não está no Hub.

```json
{ "message": "..." }
```

### `GET /api/aplicativos/fotos/{id}`

A imagem em si (PNG, JPG ou WebP). Não monte esse endereço: use os que vêm em `logo` e `galeria`.

- Vem com `Cache-Control: public, max-age=86400`, então o navegador guarda a imagem por um dia. Trocar a logo gera outro endereço, e a logo antiga nunca aparece no lugar da nova.
- Devolve `404` se a foto não existe ou se o projeto saiu do Hub.

## Campos do aplicativo

| Campo | Tipo | De onde vem / observações |
|---|---|---|
| `id` | número | Identificador do projeto no gerenciador. |
| `nome` | texto | Nome do software no formulário de registro. Sem ele, o nome do projeto. |
| `formacao` | texto ou `null` | TCC, Mestrado, Doutorado, Pós-graduação, Uso interno, ou o texto digitado em "Outro". |
| `curso` | texto ou `null` | Curso ou setor que pediu o projeto (texto livre). |
| `professor` | texto ou `null` | Professor cliente do projeto. |
| `aluno` | texto ou `null` | Aluno que pediu o projeto. |
| `desenvolvedores` | lista de textos | Desenvolvedores responsáveis (pode vir `[]`). |
| `ano_publicacao` | número | Ano da data de publicação do formulário de registro. Sem ela, o ano do semestre do projeto. |
| `sobre` | texto ou `null` | Resumo do formulário de registro de software. |
| `logo` | endereço | URL da logo. Sempre preenchido, porque sem logo o projeto não aparece. |
| `galeria` | lista de endereços | URLs dos prints, na ordem em que foram enviados (de 1 a 10). |

Campos sem valor vêm como `null`. Eles não são omitidos.

## Erros e limites

| Código | Quando |
|---|---|
| `404` | Aplicativo ou foto que não existe ou não está no Hub, ou `id` que não é um número. |
| `422` | Parâmetro em formato errado (ex.: `?q[]=x`) ou texto com mais de 255 caracteres. O JSON traz `message` e `errors` por campo. |
| `429` | Muitas requisições. O limite é **60 por minuto** nas rotas de dados e **600 por minuto** nas imagens, contado por IP. Os cabeçalhos `X-RateLimit-Limit` e `X-RateLimit-Remaining` mostram quanto resta, e `Retry-After` diz quantos segundos esperar. |

Os erros sempre vêm em JSON, com pelo menos o campo `message`.

## Exemplos rápidos

```bash
# Primeira página, mais recentes primeiro
curl https://<servidor>/api/aplicativos

# Busca + filtros, em ordem alfabética
curl "https://<servidor>/api/aplicativos?q=saude&curso=Medicina&formacao=mestrado&ordem=nome"

# Opções dos filtros
curl https://<servidor>/api/aplicativos/filtros

# Detalhe
curl https://<servidor>/api/aplicativos/15
```

```js
// No site do Hub (navegador)
const resposta = await fetch('https://<servidor>/api/aplicativos?ordem=recente&page=1');
const { data, meta, links } = await resposta.json();
```

## Onde fica no código

- Rotas: `routes/api.php`
- Controller: `app/Http/Controllers/AplicativoController.php`
- Formato do JSON: `app/Http/Resources/AplicativoResource.php`
- Regras do Hub (quem aparece, busca, ordem): `App\Models\Projeto` (`scopeNoHub`, `scopeBuscarNoHub`, `scopeDoCurso`, `scopeOrdenarNoHub`)
- Fotos: `App\Models\FotoHub` e a seção `App\Livewire\FotosHub`
- Testes: `tests/Feature/ApiAplicativosTest.php`
