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
- Acompanhar o projeto por **etapas**: Requisitos → Prototipagem (antes "Design",
  renomeada em 08/10/2026) → Desenvolvimento → Validação (fixas para todo projeto;
  a etapa Publicação saiu em 14/12/2026, e quem conclui a Validação conclui o
  projeto), cada uma com o próprio estado (Pendente, Em andamento, Em revisão,
  Concluída) e a data da última alteração. A janela do projeto mostra as etapas com
  barra de progresso e troca rápida.
  - Desde 14/12/2026, **pôr uma etapa em Em andamento, Em revisão ou Concluída conclui
    as anteriores**, e Em andamento ou Em revisão reabre as seguintes que estavam
    concluídas (Pendente não mexe nas outras); a conta precisa poder mudar todas as
    etapas alteradas.
- O quadro tem duas visões: **tabela** e **kanban** (uma coluna por etapa atual, mais
  a de concluídos). Arrastar o cartão no kanban muda as etapas, se a conta puder
  mexer em todas as etapas envolvidas.
- O status geral do projeto é **calculado pelas etapas** (todas pendentes = Não
  iniciado; todas concluídas = Concluído; senão Em andamento). "Não finalizado" é
  marcado à mão e trava o cálculo até o projeto ser retomado.
- Ao final de um semestre, iniciar um novo quadro (ex: 2027.1) sem apagar os
  projetos do quadro anterior — eles ficam no histórico.
- Excluir semestre só quando ele está vazio (criado por engano): sem projetos, sem
  projetos transferidos dele e que não seja o vigente. Semestre com projetos é
  histórico permanente.
- Excluir projeto pela janela do projeto, com confirmação: sai com as etapas, os
  recados, os anexos (os arquivos são apagados) e as
  confirmações do cliente. Não dá para desfazer.
- Buscar (sem diferenciar acento/maiúsculas), filtrar por status e ordenar a tabela
  do quadro; a tabela é paginada (50 projetos por página).
- Buscar projetos em **todos os semestres** de uma vez (página "Buscar projetos",
  `/projetos`), com o semestre de cada resultado.
- **Recados** (desde 29/10/2026, no lugar da observação única): lista de recados na
  janela do projeto, cada um com equipe (etiqueta na cor do perfil), autor e data, o
  mais novo no topo (até 2.000 caracteres). Recado não se edita; quem escreveu pode
  remover, e a CITEC remove qualquer um.
- **Anexos** (desde 26/10/2026): arquivos PDF, DOC, DOCX ou ODT de até 20 MB e
  links, com apelido. Quem não vê o projeto não abre o anexo.
- **Registro de software** — **fora da primeira versão desde 04/12/2026.** O código
  está guardado na branch `feat/registro` (a área, o certificado, o formulário do NIT, a
  API do Hub de Aplicativos e as Fotos do Hub); as tabelas e colunas continuam no banco,
  sem uso. Como era (desde 26/10/2026): área própria com os projetos
  concluídos do semestre, em tabela ou colunas pelas etapas do registro no INPI:
  Envio da documentação → Análise da documentação e pagamento → Confirmação INPI →
  Análise do INPI → Registrado.
  - Desde 29/10/2026, a equipe de registro envia o **formulário de registro do NIT
    (.docx)** na janela do projeto. O sistema lê os dados, mostra uma prévia e cruza
    os autores com os devs do projeto antes de gravar. O formulário tem CPF,
    endereço e telefone (LGPD): só a CITEC e a Equipe de registro abrem.
- **Confirmações do cliente** (desde 16/11/2026): na janela do projeto, a conta
  Cliente ligada a ele confirma "Protótipo validado" e "Liberado para apresentação",
  depois de um "Você tem certeza?". Cada confirmação vira um selo com nome e data e
  um recado; as etapas não mudam. Para o cliente é definitivo; só a CITEC desfaz.
- **Modo apresentação** (desde 09/11/2026): mural do semestre para a TV da CITEC,
  só leitura, com troca automática de páginas. Só o perfil CITEC abre.
- **Tema claro e escuro**, com botão para alternar. Telas feitas primeiro para o
  celular.

### Fora de escopo por enquanto

- Link do projeto como se fosse uma "loja de aplicativos" desenvolvidos pelo setor
  (feature sugerida, mas fica para uma fase futura).

### Sugestões registradas (28/09 e 30/09/2026)

Algumas já foram implementadas, marcadas abaixo; as outras continuam em aberto.

- **Designer responsável** — *sugestão da apresentação (30/09/2026).* Registrar
  quem fez a prototipagem no Figma (análogo aos devs responsáveis).
- **Prazos** — *sugestão (30/09/2026), formato ainda a pensar* (prazo do projeto?
  por etapa? alertas de atraso?).
- **Observação — implementada em 06/10/2026, por projeto; virou lista de recados em
  29/10/2026** (ver "Funcionalidades").
- **Papéis de acesso — implementados entre 03/11 e 16/11/2026.** Login, perfis e
  permissões por conta: ver a seção "Acesso".
- **Contato do desenvolvedor** — *ideia, ainda será pensada.* Registrar contato
  (ex: e-mail/telefone) dos devs responsáveis.
- **Galeria do projeto finalizado** — *ideia, ainda será pensada.* Após concluir,
  adicionar imagens do projeto: telas, logo e outros. Conversa com a vitrine de
  apps.
- **Importar/exportar CSV, Excel e PDF — implementado em 06/10/2026, ampliado em 26/10/2026.**
  - **Importação (CSV/Excel), com prévia antes de gravar.** As colunas são reconhecidas pelo
    nome, em qualquer ordem, e o cabeçalho pode estar até a 5ª linha. Ela aceita os dois modelos
    de planilha do setor:
    - **Planilha da CITEC** ("Projetos TCC 2026", aba do semestre): professora com "(aluno X)",
      devs com "e". A Categoria vira a finalidade e a coluna **Nome App** também serve para achar
      o projeto que já existe (desde 07/12/2026); Contato, Resumo e Documentação são ignoradas.
    - **Planilha da professora de TCC** ("TCC 2026-2.xlsx"; modelo padrão desde 07/12/2026: ALUNO, TIPO,
      TÍTULO, ORIENTADOR, OBSERVAÇÃO, com TIPO em lista Projeto/Artigo). Só a
      primeira aba é lida; as abas de banca ficam de fora. Linhas de **Artigo** nem são lidas (por
      enquanto). O ALUNO entra como **Dev(s)**. A finalidade é a categoria de quem pediu o projeto,
      não o fato de ser TCC: sem coluna de finalidade (ou com a coluna Categoria vazia) o projeto
      fica sem finalidade, e a planilha da CITEC completa depois; só a coluna "Finalidade" vazia
      ainda vira TCC, como nas planilhas antigas. Numa planilha sem a coluna TIPO, "Aluno"
      continua sendo o aluno solicitante, que é outra pessoa: o assistente do professor que
      pediu o sistema.
    - **Título repetido** na planilha (projeto em dupla ou trio, um aluno por linha) vira um
      projeto só, com os alunos juntos. Cada campo fica com o primeiro valor preenchido.
    - **Projeto que já existe no semestre** (reconhecido pelo nome ou pelo Nome App) é
      **completado** (desde 07/12/2026): ganha os alunos e matrículas que faltam e os campos vazios
      (Professor(a), Aluno solicitante, Curso, Orientador, Finalidade). Campo preenchido nunca muda,
      para não desfazer correções feitas no sistema. Um nome curto ("Thiago") não vira dev novo
      quando as palavras dele já estão, em ordem, no nome de um dev do projeto ("Thiago Jose Camelo
      Nunes"). Fluxo do semestre: importar a planilha da professora (cria os projetos) e depois a
      da CITEC (completa). A prévia mostra esses projetos em "Vão ser completados".
  - **Exportação (CSV, Excel e PDF)** no quadro. As colunas são
    as que aparecem nos dois modelos (sem Contato): Projeto, Dev(s), Professor(a), Aluno
    solicitante, Curso, Orientador e Status. A planilha também
    leva o Semestre. O arquivo do quadro pode ser reimportado como está.
  - **Coluna "Matrículas"** (desde 16/11/2026): liga o projeto às contas Desenvolvedor e
    Cliente, como o campo "Acesso CESMAC". Na importação, linhas do mesmo projeto juntam as
    matrículas e um projeto que já existe ganha só as que faltam. Só aparece (no modelo, na
    importação e na exportação) para quem edita projetos.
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
| Finalidade | Opcional. Lista fixa: TCC, Mestrado, Doutorado, Pós-graduação, Uso interno ou Outro — com "Outro", um texto livre (obrigatório) diz qual |
| Orientador | Vem da planilha complementar hoje usada |
| Acesso CESMAC | Opcional. Matrículas ou usuários CESMAC (separados por vírgula, ponto e vírgula ou quebra de linha) das contas Desenvolvedor e Cliente que veem o projeto. Também vem da coluna "Matrículas" da planilha. Só quem edita projetos vê e altera, porque é dado pessoal |
| Semestre | Ex: "2026.2" — define a qual quadro o projeto pertence |
| Status | Ver abaixo |

## Status do projeto

Calculado pelas etapas (ver "Funcionalidades"), menos o "Não finalizado":

- **Não iniciado** — todas as etapas pendentes (padrão ao criar um projeto)
- **Em andamento** — alguma etapa começou e nem todas estão concluídas
- **Concluído** — todas as etapas concluídas
- **Não finalizado** — marcado à mão por quem edita projetos; trava o cálculo até o
  projeto ser retomado

## Acesso

**Login desde 03/11/2026** (antes: sem autenticação, acesso por link). O login fica
dentro do próprio gerenciador. A ideia de um serviço de acesso separado,
compartilhado com o portfólio da CITEC, ficou para depois.

### Contas

- Não existe "criar conta": **só a CITEC cadastra**, na tela Usuários e permissões.
  É uma medida de proteção e também deixa a CITEC dar o nome (apelido) que quiser
  a cada conta. Estar no "Acesso CESMAC" de um projeto não cria conta.
- Há dois tipos de conta:
  - **Acadêmica** — pessoal da CESMAC (professores, equipes, alunos). A conta guarda
    a **matrícula ou o usuário CESMAC**; o email é opcional, só para contato.
  - **Externa** — a conta da CITEC e parceiros de fora. Entra com **email (de
    qualquer domínio) e senha**.
- Conta desativada não entra (e sai na hora, se estiver usando). A CITEC pode
  reativá-la.
- A tela de usuários mostra o último acesso de cada conta.
- A primeira conta da CITEC é criada no servidor com
  `php artisan usuarios:criar-citec` (ver `docs/deploy.md`).

### Login com a conta CESMAC (SSO) — desde 16/11/2026

- A tela de login tem o botão **"Entrar com CESMAC"**, que leva ao SSO da
  instituição. A pessoa entra lá e volta para o gerenciador. Sem popup.
- Segurança: OAuth2 com código de autorização, **PKCE (S256)** e `state` de uso
  único. O token é conferido: assinatura RS256, emissor (`iss`) e destinatário
  (`aud`).
- A matrícula vem no `sub` do token. Ela precisa ser a de uma **conta acadêmica
  ativa já cadastrada pela CITEC**. Se não for, a tela diz "Sua conta CESMAC ainda
  não tem acesso ao gerenciador. Peça à equipe CITEC."
- Sem o `client_id` do SSO configurado, o botão não aparece.

### Login com email e senha (contas externas)

- Ao ser cadastrada, a pessoa recebe por email uma **senha temporária** (vale 7
  dias). No primeiro acesso o sistema obriga a criar a própria senha.
- **Esqueceu a senha?** — a pessoa informa o email e recebe um **código de 6
  números** (vale 15 minutos, 5 tentativas; no máximo 3 pedidos a cada 10 minutos),
  digita o código e cria uma senha nova. A tela responde igual para email com ou sem
  conta.
- Senha: pelo menos 8 caracteres, com 4 letras (pelo menos 1 maiúscula e 1
  minúscula) e 4 números. A nova não pode ser igual à atual.
- Depois de 5 senhas erradas, o login fica bloqueado por 1 minuto.
- O envio real de email depende da TI da CESMAC liberar a conta da CITEC no
  Microsoft 365 (ver `docs/deploy.md`).

### Perfis e permissões — valendo desde 16/11/2026

Cada ação é conferida no servidor, e o que a conta não pode fazer não aparece na tela.

| Perfil | O que pode |
|---|---|
| CITEC | Tudo, inclusive gerenciar usuários, modo apresentação e desfazer confirmações do cliente. Não pode ser alterado (ninguém se tranca do lado de fora). |
| Professora de TCC | Ver o quadro, mudar todas as etapas, importar, exportar, escrever recados e anexar. |
| Equipe de design | Ver o quadro e mudar só as etapas Requisitos e Prototipagem; recados e anexos. |
| Desenvolvedor | Ver o quadro **só dos projetos com a matrícula dele**; recados e anexos. |
| Cliente | Ver o quadro **só dos projetos com o login dele**; recados e confirmações do cliente (protótipo validado, liberado para apresentação). |
| Personalizado | A CITEC liga as permissões uma a uma. Conta externa com esse perfil aparece nos recados como "Visitante". |

- **Desenvolvedor e Cliente** só podem ser contas acadêmicas. O filtro vale em tudo:
  quadro, menu de semestres, contagens, busca, link direto para o projeto,
  anexos e exportação.
- As **matrículas** também são dado pessoal: só quem edita projetos as vê e altera
  (detalhe do projeto, formulário, planilhas).
- Montar ou editar um perfil na aba **Perfis** ainda é só **prévia** (não fica
  salvo). Cada conta recebe um dos perfis prontos ou o Personalizado.
- Quem usa não é da área de tecnologia: telas e mensagens em português simples.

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
- **Autenticação**: SSO da CESMAC (OAuth2 + PKCE) para as contas acadêmicas e
  email e senha para as externas (ver seção "Acesso").
- **Hospedagem da aplicação**: inicialmente em servidor próprio da faculdade, com
  PHP-FPM atrás de um servidor web (nginx), gerenciados pelo systemd (passo a passo em
  `docs/deploy.md`). Domínio e SO exatos ainda a confirmar com a faculdade.
- **Automação de tarefas**: Makefiles (ex: setup, rodar servidor, migrations,
  testes) em vez de comandos `artisan`/`composer`/`npm` diretos na mão.

## Decisões em aberto

- Domínio e certificado HTTPS no servidor da faculdade (o processo de deploy já está
  definido: nginx + PHP-FPM, ver `docs/deploy.md`).

## Status deste documento

Atualizado em 16/11/2026, quando a `develop` foi para a `main` pela primeira vez (PR
#6). Reflete o sistema em uso: login, perfis valendo, projetos por matrícula e
confirmações do cliente. Continua sendo atualizado junto com o usuário.
