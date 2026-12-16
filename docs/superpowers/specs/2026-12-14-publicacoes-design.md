# Publicações — desenho

Conversa de 14/12/2026; aprovado pelo usuário no mesmo dia. Modelo de referência: a aba "Planilha1" de `Registros.xlsx` do usuário (só para entender
os campos; **nenhum dado dela entra no sistema**).

## Por quê

A CITEC acompanha numa planilha, app por app, como foi a publicação de cada projeto nas lojas (Android, iOS) e na
web, e em que pé está o registro no INPI. A ideia é trazer esse acompanhamento para o sistema: os projetos
concluídos aparecem sozinhos numa aba da CITEC, e a equipe só preenche a publicação e o registro. Com isso a
publicação deixa de ser uma etapa do quadro.

## Objetivos

1. **Aba "Publicações"**, exclusiva do perfil CITEC, listando todos os projetos **concluídos** do sistema (de todos
   os semestres), com o semestre de cada um vindo do próprio projeto.
2. Para cada projeto, a CITEC preenche:
   - **Android**, **iOS** e **Web**: uma situação cada (lista abaixo), com **motivo** quando a situação pede;
   - **Registro (INPI)**: situação e, se registrado, o número.
3. **Exportação** do que está na tela (filtros aplicados) em **PDF com as logos do CESMAC e da CITEC** (como o PDF do
   quadro) e **Excel**.
4. **Tirar a etapa Publicação**: o fluxo passa a ter 4 etapas (Requisitos → Prototipagem → Desenvolvimento →
   Validação), mais a coluna "Concluído" do kanban.

## Fora (não-objetivos)

- Apps antigos que nunca passaram pelo gerenciador: o usuário resolve depois (cadastrando como projeto, se quiser).
- Importar a planilha `Registros.xlsx`.
- Ligação com o registro de software da branch `feat/registro` (`registros_software`): continua fora da v1. Quando
  voltar, o registro deve ler/combinar com a situação de registro daqui (decisão para essa hora).
- Histórico de mudanças da publicação, anexos de prints, links das lojas.

## Anti-objetivos

- Alunos, clientes, professoras e equipes **não** veem a aba, a rota, os dados nem a exportação.
- Tirar a etapa não pode mudar o status de projeto nenhum para pior: quem estava concluído continua; quem só
  faltava a Publicação passa a concluído; "Não finalizado" marcado à mão continua.

## Dados

Tabela nova **`publicacoes`**, 1:1 com `projetos` (`projeto_id` único, `cascadeOnDelete`). A linha só é criada quando
alguém salva algo; projeto concluído sem linha aparece na aba com tudo em branco.

| Campo | Tipo | Valores |
|---|---|---|
| `android`, `ios`, `web` | string nula | chave da situação (lista abaixo); nulo = em branco |
| `android_motivo`, `ios_motivo`, `web_motivo` | string nula (até 255) | só com `recusado` ou `incompativel`; nas outras situações é apagado ao salvar |
| `registro` | string nula | `solicitado`, `registrado`, `nao_registravel`; nulo = em branco |
| `registro_numero` | string nula (até 50) | obrigatório com `registrado`, apagado nas outras; texto livre (ex.: `BR 51 2024 000565 0`) |

**Situações de publicação** (chave → rótulo): `sim` → Sim · `nao` → Não · `nao_publicavel` → Não publicável ·
`abandonado` → Abandonado ou sem dados · `suspenso` → Suspenso · `doado` → Doado · `aguardando_teste` → Aguardando
teste · `recusado` → Recusado (pede motivo) · `incompativel` → Incompatível (pede motivo).

**Registro** (chave → rótulo): `solicitado` → Solicitado · `registrado` → Registrado (pede número) ·
`nao_registravel` → Não registrável.

Motivo: opcional (o usuário pode registrar "Recusado" sem saber o motivo ainda). Número: obrigatório com Registrado.

Se o projeto **deixar de estar concluído** (etapa reaberta, "Não finalizado"), ele some da aba, mas a linha de
`publicacoes` continua gravada e volta a aparecer quando concluir de novo (mesma regra do hash).

## A aba

- Rota `GET /publicacoes` (nome `publicacoes`), componente Livewire próprio. Acesso: novo Gate `ver_publicacoes` =
  `ehCitec()` (como `ver_painel_dados`). Link no menu lateral logo depois de "Painel de dados", só com
  `@can('ver_publicacoes')`.
- Tabela: **Projeto** (nome; clicar abre o projeto na janela do quadro do semestre dele, rota `projetos.show`
  existente), **Semestre**, **Android**, **iOS**, **Web**, **Registro**. Situação mostrada como pílula com o rótulo;
  motivo embaixo, em texto menor; registro mostra o número quando registrado.
- **Edição**: por linha ("Editar" abre os campos daquela linha no lugar: 3 selects + 3 motivos + select do registro +
  número; Salvar/Cancelar). Motivo e número só aparecem quando a situação pede.
- **Filtros**: semestre (todos ou um), busca por nome do projeto (sem acento/maiúsculas, como a busca do quadro).
  Ordem padrão: semestre mais recente primeiro, depois nome. Paginação no padrão das outras tabelas.
- Celular primeiro: no celular cada projeto vira um cartão com as mesmas informações.

## Exportação

- Botão "Exportar" com PDF e Excel (padrão da janela de exportar do quadro), rota `GET /publicacoes/exportar/{formato}`
  com os mesmos filtros da tela; só `ver_publicacoes`.
- Colunas: Projeto, Semestre, Android, iOS, Web, Registro. Nas situações com motivo, a célula traz
  `Recusado (motivo)`; no registro, `Registrado` vira o número.
- PDF: mesmo cabeçalho com as logos do CESMAC e da CITEC do PDF do quadro (`resources/views/exportacao/pdf.blade.php`),
  título "Publicações", paisagem.

## Tirar a etapa Publicação

- `Etapa::NOMES` sem `publicacao`; rótulo sai de `ROTULOS_NOME`.
- **Migração de dados** (uma vez): apaga as linhas `etapas` com `nome = 'publicacao'` e recalcula o status de todos os
  projetos (respeitando "Não finalizado"). O `down` recria a etapa: `concluida` nos projetos concluídos, `pendente`
  nos demais.
- Permissão `etapa_publicacao` sai de `PreviaAcessos::PERMISSOES` e de `LISTAS`; contas personalizadas que a tinham
  simplesmente deixam de ter (o código já ignora chaves desconhecidas — conferir).
- Telas com "5" fixo passam a usar a quantidade de etapas: `projetos/cartao.blade.php` ("de 5 etapas") e
  `quadro/painel.blade.php` (barra e "de 5 concluídas").
- Planilhas: a coluna "Publicação" sai do modelo/guia da importação e da exportação; uma planilha antiga que ainda
  traga "Publicação" importa sem erro, com a coluna ignorada em silêncio (como o Hash).
- Dados de exemplo/demonstração (seeders) sem a etapa.
- `docs/requisitos.md` e `README.md`: fluxo de 4 etapas.
- **Quem conclui (decisão do usuário, 14/12):** sem Publicação, a última etapa é Validação; quem tem `etapa_validacao`
  conclui o projeto (arrastar para "Concluído" ou concluir Validação). Sem permissão nova.
- Conta personalizada cuja única etapa era `etapa_publicacao` perde também `mudar_etapas` (ficaria sem etapa nenhuma),
  na mesma migração.
- Projetos que estavam no meio da Publicação passam a concluídos e entram na aba com os campos em branco.

## Abordagens consideradas

- **Tabela própria `publicacoes` (escolhida pelo usuário):** isola os dados da publicação, facilita mexer depois e
  combinar com o registro do INPI quando a `feat/registro` voltar.
- Campos direto em `projetos` (~8 colunas): mais simples de ler, mas mistura no projeto campos que só valem depois de
  concluído; descartada.
- Cadastro independente (lista solta com semestre digitado, para incluir apps antigos): descartado pelo usuário —
  a aba lista os projetos do sistema; os antigos ele resolve depois.

## Decisões minhas (a conferir)

- Nomes: aba "Publicações", rota `/publicacoes`, Gate `ver_publicacoes`, tabela `publicacoes`.
- Motivo opcional; número obrigatório com Registrado; "?" da planilha = em branco.
- Edição por linha (não célula a célula), Excel + PDF (sem CSV).
- Ordem padrão semestre desc + nome.
- Semestre mostrado = `quadro_id` atual do projeto (se transferido, o de destino), não o de origem.

## Deixado para quem constrói

Classes de estilo, estrutura do componente, como reaproveitar o exportador do quadro, nomes de métodos.
