# Gerenciador de Projetos — CITEC

## Contexto

O setor de inovação e tecnologia da faculdade mantém, hoje, o controle dos projetos
de cada semestre em um quadro físico (whiteboard). Nele constam:

- Nome do projeto
- Professor/cliente que solicitou (docente ou setor)
- Aluno que participa do pedido/solicitação
- Aluno(s) desenvolvedor(es) responsável(is) (curso de Sistemas de Informação)
- Curso/setor solicitante (ex: Odontologia, Financeiro, Marketing...)
- Finalidade (ex: mestrado, pós-graduação, uso interno...) — no sistema, lista fixa (ver
  "Modelo de dados")

Há também uma planilha complementar com o orientador de cada projeto.

## Objetivo

Substituir/complementar o quadro físico por um gerenciador web interno, permitindo
cadastrar, visualizar, editar e acompanhar o status de cada projeto, organizados por
semestre.

## Funcionalidades (MVP)

- Listar projetos organizados por **quadros de semestre** (ex: quadro "2026.2",
  quadro "2027.1"...). O quadro do semestre vigente é o padrão exibido; deve ser
  possível navegar entre quadros de semestres diferentes. Desde 26/10/2026, o vigente é o
  **semestre da data da máquina** (jan–jun = AAAA.1, jul–dez = AAAA.2), criado sozinho se
  ainda não existir; um semestre futuro pode ser criado antes da hora, mas só vira o padrão
  quando a data chegar.
- Cadastrar novo projeto (sem limite de quantidade por semestre).
- Clicar em um projeto específico para ver/editar seus dados.
- Acompanhar o projeto por **etapas**: Requisitos → Design → Desenvolvimento →
  Validação → Publicação (fixas para todo projeto), cada uma com o próprio estado
  (Pendente, Em andamento, Em revisão, Concluída) e a data da última alteração. O
  painel lateral mostra um resumo com barra de progresso e troca rápida; o botão
  "Abrir projeto" leva à página do projeto, com a linha do tempo das etapas.
- O status geral do projeto é **calculado pelas etapas** (todas pendentes = Não
  iniciado; todas concluídas = Concluído; senão Em andamento). "Não finalizado" é
  marcado à mão e trava o cálculo até o projeto ser retomado.
- Ao final de um semestre, iniciar um novo quadro (ex: 2027.1) sem apagar os
  projetos do quadro anterior — eles ficam no histórico.
- Excluir semestre só quando ele está vazio (criado por engano): sem projetos, sem
  projetos transferidos dele e que não seja o vigente. Semestre com projetos é
  histórico permanente.
- Excluir projeto pela janela do projeto, com confirmação: sai com as etapas, a
  observação e os anexos (os arquivos são apagados). Não dá para desfazer.
- Buscar (sem diferenciar acento/maiúsculas), filtrar por status e ordenar a tabela
  do quadro; a tabela é paginada (50 projetos por página).
- Buscar projetos em **todos os semestres** de uma vez (página "Buscar projetos",
  `/projetos`), com o semestre de cada resultado.

### Fora de escopo por enquanto

- Link do projeto como se fosse uma "loja de aplicativos" desenvolvidos pelo setor
  (feature sugerida, mas fica para uma fase futura).

### Próximas funcionalidades (registradas em 28/09 e 30/09/2026, ainda não implementadas)

- **Designer responsável** — *sugestão da apresentação (30/09/2026).* Registrar
  quem fez a prototipagem no Figma (análogo aos devs responsáveis).
- **Prazos** — *sugestão (30/09/2026), formato ainda a pensar* (prazo do projeto?
  por etapa? alertas de atraso?).
- **Observação — implementada em 06/10/2026, por projeto** (não por etapa): texto
  livre opcional (até 2.000 caracteres), editável direto na janela do projeto e na
  página dele, também no formulário e nas planilhas de importação/exportação.
- **Papéis de acesso** — *sugestão (30/09/2026), a desenhar.* Separar quem só
  visualiza (ex: alguém de fora que quer ver como está um projeto — sem editar
  nada), a equipe (edita tudo) e os estagiários (só algumas funções). Exige
  **login**, que estava fora do MVP (acesso por link) — é a mudança de maior
  impacto das sugestões e deve ser planejada antes das outras que dependam dela.
- **Contato do desenvolvedor** — *ideia, ainda será pensada.* Registrar contato
  (ex: e-mail/telefone) dos devs responsáveis.
- **Galeria do projeto finalizado** — *ideia, ainda será pensada.* Após concluir,
  adicionar imagens do projeto: telas, logo e outros. Conversa com a vitrine de
  apps.
- **Importar/exportar CSV, Excel e PDF — implementado em 06/10/2026, ampliado em 26/10/2026.**
  - **Importação (CSV/Excel), com prévia antes de gravar.** As colunas são reconhecidas pelo
    nome, em qualquer ordem, e o cabeçalho pode estar até a 5ª linha. Ela aceita os dois modelos
    de planilha do setor:
    - "Projetos TCC 2026 - 2026.1.csv": professora com "(aluno X)", devs com "e". Categoria,
      Contato e Resumo são ignoradas.
    - "TCC 2026-2.xlsx": colunas ALUNO, TIPO, TÍTULO, ORIENTADOR. Só a primeira aba é lida; as
      abas de banca ficam de fora. Linhas de **Artigo** nem são lidas (por enquanto). O ALUNO
      entra como **Dev(s)** e a finalidade fica TCC. Numa planilha sem a coluna TIPO, "Aluno"
      continua sendo o aluno solicitante, que é outra pessoa: o assistente do professor que
      pediu o sistema.
    - **Título repetido** na planilha (projeto em dupla ou trio, um aluno por linha) vira um
      projeto só, com os alunos juntos. Cada campo fica com o primeiro valor preenchido.
    - **Projeto que já existe no semestre** só ganha os alunos que faltam em Dev(s). Nenhum
      outro campo muda, para não desfazer correções feitas no sistema. A prévia mostra esses
      projetos em "Vão ganhar alunos".
  - **Exportação (CSV, Excel e PDF)** no quadro e na área de registro de software. As colunas são
    as que aparecem nos dois modelos (sem Contato): Projeto, Dev(s), Professor(a), Aluno
    solicitante, Curso, Orientador e Status (no registro, Etapa do registro). A planilha também
    leva o Semestre. O arquivo do quadro pode ser reimportado como está.
  - **A exportação segue a busca e os filtros da tela.** Isso também serve de **levantamento**:
    filtre por finalidade ou status e exporte para ver, por exemplo, quais tipos de projeto mais
    saem num semestre. Para ninguém confundir com a lista completa:
    - antes de escolher o formato, o menu Exportar avisa o que vai sair ("Vai exportar 4 de 19
      projetos de 2026.2, filtrados por Status: Concluído") e oferece "Exportar o semestre
      inteiro";
    - o mesmo resumo vai na primeira linha da planilha (a importação pula essa linha) e no
      subtítulo do PDF.
  - **PDF** institucional: logo do CESMAC à esquerda, selo do CITEC à direita, título no centro e
    tabela com cabeçalho azul repetido em cada página, mais "Página X de Y" no rodapé.
  - **Importar no registro de software** fica para quando o setor tiver um modelo próprio.

- **Filtro por finalidade e transferência entre semestres — implementados em 06/10/2026.**
  O quadro filtra por uma ou várias finalidades (inclusive "não informada"). Um projeto
  pode ser transferido para outro semestre pela janela dele: leva etapas, status e
  observação, e passa a mostrar "Transferido de AAAA.N" (tabela, kanban, janela, busca
  e planilha exportada). A página própria do projeto saiu (redundante com a janela);
  o endereço antigo abre a janela no quadro do semestre do projeto.

## Modelo de dados — Projeto

| Campo | Descrição |
|---|---|
| Nome do projeto | Título do projeto |
| Professor/cliente | Quem solicitou (docente ou setor) |
| Aluno solicitante | Aluno que participa do pedido |
| Dev(s) responsável(is) | Aluno(s) desenvolvedor(es) (S.I.) |
| Curso/setor solicitante | Ex: Odontologia, Financeiro, Marketing |
| Finalidade | Opcional. Lista fixa: TCC, Mestrado, Pós-graduação, Uso interno ou Outro — com "Outro", um texto livre (obrigatório) diz qual |
| Orientador | Vem da planilha complementar hoje usada |
| Semestre | Ex: "2026.2" — define a qual quadro o projeto pertence |
| Status | Ver abaixo |

## Status do projeto

- **Não iniciado** — padrão ao criar um projeto
- **Em andamento**
- **Concluído**
- **Não finalizado**

## Acesso

**Login desde 03/11/2026** (antes: sem autenticação, acesso por link). Decidido
manter o login dentro do próprio gerenciador por enquanto (a ideia de um serviço de
acesso separado, compartilhado com o portfólio da CITEC, ficou para depois).

- Entra pelo **email acadêmico** (@cesmac.edu.br). Não existe "criar conta": só a
  CITEC cadastra, na tela Usuários e permissões.
- Ao ser cadastrada, a pessoa recebe por email uma **senha temporária** (vale 7
  dias). No primeiro acesso o sistema obriga a criar a própria senha.
- **Esqueceu a senha?** — na tela de login a pessoa informa o email e recebe um
  **código de 6 números** (vale 15 minutos, 5 tentativas), digita o código e cria
  uma senha nova. A tela responde igual para email com ou sem conta.
- Quem usa não é da área de tecnologia: telas e mensagens em português simples.
- Conta desativada não entra (e sai na hora, se estiver usando).
- Por enquanto só "gerenciar usuários" é conferido; os perfis e as demais
  permissões ainda são a prévia e serão aplicados depois.
- O envio real de email depende da TI da CESMAC liberar a conta da CITEC no
  Microsoft 365 (ver `docs/deploy.md`).

## Stack

- **Laravel (PHP)** — trocado pelo usuário em 06/10/2026 (antes: Ruby on Rails).
  Atende o mesmo perfil: CRUD interno, poucos usuários simultâneos, gestão de
  registros com status; Eloquent cobre bem o modelo de dados relacional.
- **Banco de dados**: **PostgreSQL próprio**, instalado direto na máquina de
  desenvolvimento e no servidor da faculdade (sem serviço externo). Backup diário
  com `pg_dump` no servidor. Substituiu o Neon em 30/09/2026 por decisão do usuário.
- **Sem Docker** — nem no ambiente de desenvolvimento, nem no deploy.
- **Frontend/UI**: Blade + Livewire (com Alpine.js, que vem junto) — telas
  renderizadas no servidor e interativas sem um frontend separado em React/Vue.
- **CSS**: Tailwind, compilado pelo Vite (Node/npm só como ferramenta de build).
- **Autenticação**: nenhuma no MVP (ver seção "Acesso").
- **Hospedagem da aplicação**: inicialmente em servidor próprio da faculdade, com
  PHP-FPM atrás de um servidor web (nginx), gerenciados pelo systemd (passo a passo em
  `docs/deploy.md`). Domínio e SO exatos ainda a confirmar com a faculdade.
- **Automação de tarefas**: Makefiles (ex: setup, rodar servidor, migrations,
  testes) em vez de comandos `artisan`/`composer`/`npm` diretos na mão.

## Decisões em aberto

- Domínio e certificado HTTPS no servidor da faculdade (o processo de deploy já está
  definido: nginx + PHP-FPM, ver `docs/deploy.md`).

## Status deste documento

Levantamento inicial de requisitos, em construção junto com o usuário.
