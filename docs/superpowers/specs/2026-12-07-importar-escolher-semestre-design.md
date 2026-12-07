# Importar planilha escolhendo o semestre

Data: 07/12/2026 · Tamanho: mudança pequena (design curto)

## Por quê
Hoje a importação grava sempre no semestre do quadro aberto. Para importar a planilha de outro período letivo é preciso primeiro abrir o quadro daquele semestre. O pedido é escolher o semestre na própria tela de importar.

## Objetivos
- Na tela de importar, um campo **Semestre** que já vem com o semestre do quadro aberto.
- A lista mostra **só os semestres que já existem**, do mais recente para o mais antigo. A importação não cria semestre (decisão do usuário): criar semestre continua sendo feito na tela de semestres, com as regras de lá.
- A prévia e a gravação usam o semestre escolhido. "Já existe no semestre" e "ganha alunos" comparam com os projetos **desse** semestre.
- A prévia diz em qual semestre os projetos vão entrar.
- Quando o semestre escolhido não é o do quadro aberto, a tela de concluído traz um link para abrir aquele semestre. O quadro aberto não muda sozinho.

## Fora do escopo
- Criar semestre pela importação.
- Ler o semestre de uma coluna da planilha. A coluna "Semestre" continua só reconhecida, sem efeito.
- Dividir uma planilha entre vários semestres.

## O que não pode acontecer
- O navegador trocar o semestre entre a prévia e a confirmação: a gravação usa o semestre da prévia, travado no servidor.
- Importar num semestre que não existe (id inventado ou apagado entre a escolha e a gravação). Isso tem que dar erro de validação, sem exceção nem gravação.
- Quem não tem a permissão `importar` conseguir usar a tela. Isso continua como já é hoje: `authorize('importar')` no boot.

## Design
**Backend (`App\Livewire\ImportarProjetos`)**
- `#[Locked] public Quadro $quadro` continua sendo o quadro aberto (de onde veio).
- Novo `public ?int $semestre`, com o id do quadro escolhido. Começa com `$quadro->id` no `mount`. Pode ser alterado pelo navegador.
- Novo `#[Locked] public ?int $destinoId`, com o semestre da prévia. É preenchido em `updatedArquivo` e é ele que `importar()` usa.
- `updatedArquivo`: valida `semestre` (obrigatório, `exists:quadros,id`) junto com o arquivo, carrega o `Quadro` escolhido e chama `analisar()` com ele.
- `importar()`: busca o quadro de `destinoId`. Se ele não existir mais, volta para "escolher" com erro no `semestre` e não grava nada.
- `recomecar()` mantém o semestre escolhido.
- Para a view: a lista de semestres (`Quadro::recentesPrimeiro()->get()`) e o quadro de destino (para o texto da prévia e do concluído).
- O evento `projetos-importados` continua sendo disparado.

**Frontend (`livewire/importar-projetos.blade.php` e `quadro/painel.blade.php`)**
- Etapa "escolher": um `<select>` "Semestre", com rótulo visível, acima da área do arquivo, no estilo dos selects do sistema. O erro aparece embaixo dele.
- Etapa "prévia": uma linha "Os projetos entram no semestre X".
- Etapa "concluída": "… importados no semestre X". Quando X é diferente do quadro aberto, um link "Abrir semestre X" (`route('quadros.show', X)`).
- No cabeçalho do painel, o texto "Eles entram no semestre {{ $quadro }}" vira algo como "Selecione a planilha e o semestre em que os projetos entram."

## Testes
- O semestre começa com o quadro aberto, e a lista tem todos os semestres que existem.
- Escolher outro semestre: a prévia compara com os projetos dele, e a gravação entra nele, não no aberto.
- Trocar o semestre depois da prévia não muda o destino da gravação.
- Um semestre que não existe dá erro de validação. Um semestre apagado entre a prévia e a confirmação não grava nada.
- Na tela: o select com rótulo, o texto da prévia com o semestre e o link para abrir o semestre quando ele é outro.
