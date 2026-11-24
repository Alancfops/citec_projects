# PRD — Gerenciador de Projetos CITEC

**Status:** Rascunho — MVP ainda não iniciado
**Última atualização:** 2026-09-17

## 1. Resumo

O setor de inovação e tecnologia (CITEC) de uma faculdade gerencia hoje, por meio
de um quadro físico (whiteboard) e uma planilha complementar, os projetos de
software desenvolvidos a cada semestre por alunos do curso de Sistemas de
Informação — em sua maioria, trabalhos de conclusão de curso (TCC).

Este documento define os requisitos do **Gerenciador de Projetos CITEC**, uma
aplicação web interna que substitui o quadro físico, permitindo cadastrar,
consultar, editar e acompanhar o status de cada projeto, organizados por
semestre.

## 2. Problema

O controle atual depende de um quadro físico e uma planilha separada:

- Informação espalhada em dois lugares (quadro + planilha do orientador).
- Sem histórico estruturado: quando o quadro é apagado/reaproveitado a cada
  semestre, não há um registro consultável dos períodos anteriores.
- Sem visibilidade de status de andamento além do que está escrito à mão.
- Não escala bem à medida que o número de projetos por semestre cresce (turmas
  maiores podem gerar 50+ projetos em um único semestre).

## 3. Objetivo

Fornecer um lugar único, web, onde o setor cadastra e acompanha todos os
projetos de cada semestre, com histórico permanente e status estruturado,
substituindo o quadro físico como fonte de verdade.

## 4. Público-alvo

- **Usuários:** funcionários do setor de inovação e tecnologia da faculdade.
- **Acesso:** apenas via link direto, compartilhado internamente. Sem tela de
  login no MVP — ver seção 9 (Segurança e Acesso).
- Não há personas de aluno/professor com acesso direto ao sistema no MVP; eles
  são apenas dados registrados pelo setor, não usuários da aplicação.

## 5. Escopo do MVP

### 5.1 Funcionalidades incluídas

1. **Quadros por semestre** — os projetos são agrupados visualmente por
   semestre (ex: "2026.2", "2027.1"...). O quadro do semestre vigente é exibido
   por padrão; deve ser possível navegar para quadros de semestres anteriores.
2. **Cadastro de projeto** — criar um novo projeto dentro do quadro do
   semestre corrente, sem limite de quantidade (turmas grandes podem gerar bem
   mais que os ~10-15 projetos/semestre históricos; o sistema deve suportar
   confortavelmente cenários de 50+ por semestre).
3. **Consulta e edição** — clicar em um projeto abre seus dados para
   visualização e edição.
4. **Gestão de status** — alterar o status de um projeto a qualquer momento
   (ver seção 6.2).
5. **Virada de semestre** — ao iniciar um novo semestre, um novo quadro é
   criado; os quadros anteriores permanecem intactos como histórico
   consultável, nunca apagados.

### 5.2 Fora de escopo (fase futura)

- **Vitrine/"loja de aplicativos"**: cada projeto ter um link para o app
  publicado, como um catálogo público dos softwares desenvolvidos pelo setor.
  Ideia validada como valiosa, mas explicitamente adiada para depois do MVP do
  gerenciador estar entregue e estável.
- Autenticação/login (ver seção 9 — só entra se o acesso via link deixar de
  ser suficiente).
- Contas de usuário individuais/multiusuário com permissões diferenciadas.
- **Contato do desenvolvedor** *(ideia em avaliação)*.
- **Galeria do projeto finalizado** *(ideia em avaliação)*: telas, logo e
  outras imagens após a conclusão.
- **Importar no registro de software**: aguarda saber se o setor tem um modelo próprio
  (importar/exportar no quadro e exportar o registro já existem; ver `docs/requisitos.md`).
- **Sugestões da apresentação (30/09/2026), a desenhar:** designer responsável
  pela prototipagem no Figma; prazos; observação; **papéis de acesso**
  (visitante só visualiza, equipe edita, estagiário com funções limitadas) —
  este último exige autenticação e reabre a decisão da seção 9.

## 6. Modelo de dados

### 6.1 Projeto

| Campo | Descrição |
|---|---|
| Nome do projeto | Título do projeto |
| Professor/cliente | Docente ou setor que solicitou |
| Aluno solicitante | Aluno que participa do pedido |
| Dev(s) responsável(is) | Aluno(s) desenvolvedor(es), curso de Sistemas de Informação |
| Curso/setor solicitante | Ex: Odontologia, Financeiro, Marketing |
| Finalidade | Opcional. Lista fixa: TCC, Mestrado, Doutorado, Pós-graduação, Uso interno, Outro (com "Outro", texto livre obrigatório) |
| Orientador | Hoje vive numa planilha separada; passa a ser campo nativo |
| Semestre | Ex: "2026.2" — define a qual quadro o projeto pertence |
| Status | Ver 6.2 |

### 6.2 Status do projeto

| Status | Descrição |
|---|---|
| Não iniciado | Status padrão ao criar um projeto |
| Em andamento | Desenvolvimento em curso |
| Concluído | Projeto finalizado com sucesso |
| Não finalizado | Projeto encerrado sem conclusão |

O status é **calculado pelas etapas** (seção 6.4): todas pendentes = Não
iniciado; todas concluídas = Concluído; qualquer outra combinação = Em andamento.
Só "Não finalizado" é marcado à mão; enquanto marcado, o cálculo não mexe no
status, e ao retomar o projeto ele volta ao calculado.

### 6.4 Etapas do projeto

Todo projeto tem as mesmas 5 etapas, nesta ordem: Requisitos, Design,
Desenvolvimento, Validação, Publicação. Cada etapa tem um estado — Pendente, Em
andamento, Em revisão ou Concluída — e a data da última alteração. Não há
observação nem prazo por etapa.

### 6.3 Semestre

Agrupador dos projetos (ex: "2026.2"). Cada projeto pertence a exatamente um
semestre. Semestres não têm campos além do identificador no MVP.

## 7. Requisitos funcionais

- **RF01**: O sistema deve exibir, por padrão, o quadro do semestre vigente.
- **RF02**: O usuário deve poder navegar entre quadros de diferentes
  semestres.
- **RF03**: O usuário deve poder cadastrar um novo projeto, associado ao
  semestre atualmente selecionado.
- **RF04**: O sistema não deve impor limite de quantidade de projetos por
  semestre.
- **RF05**: O usuário deve poder clicar em um projeto para visualizar seus
  dados completos.
- **RF06**: O usuário deve poder editar qualquer campo de um projeto
  existente.
- **RF07**: O usuário deve poder marcar um projeto como "Não finalizado" e
  retomá-lo; os demais status são calculados pelas etapas (RF12).
- **RF08**: Novos projetos devem ser criados com status "Não iniciado" por
  padrão.
- **RF09**: Ao criar um novo semestre/quadro, os projetos de semestres
  anteriores devem permanecer acessíveis e inalterados (histórico
  permanente).
- **RF10**: O usuário deve poder buscar projetos em todos os semestres de uma
  vez (nome, professor/cliente ou devs, sem diferenciar acentos/maiúsculas),
  com filtro opcional de status.
- **RF11**: A tabela do quadro e a busca geral devem ser paginadas (50 por
  página), mantendo busca, filtro e ordenação ao trocar de página.
- **RF12**: Cada projeto deve ter as 5 etapas fixas (seção 6.4). O painel
  lateral (clique no quadro) mostra um resumo — barra de progresso e lista com
  troca rápida de estado — e o botão "Abrir projeto"; a página do projeto
  (acesso direto a `/projetos/:id`) mostra a linha do tempo e cada etapa com os
  4 estados como botões. O status geral, a linha do quadro e os contadores se
  atualizam sem recarregar.

## 8. Requisitos não funcionais

- **RNF01 — Sem Docker**: nem no ambiente de desenvolvimento, nem no deploy.
- **RNF02 — Volume de dados**: o sistema deve suportar confortavelmente
  cenários de 50+ projetos por semestre ao longo de múltiplas décadas de uso,
  sem necessidade de arquitetura especial (validado: bem dentro da capacidade
  do free tier do banco escolhido).
- **RNF03 — Simplicidade operacional**: preferência por stack e ferramentas
  simples de manter por uma equipe pequena/interna, evitando infraestrutura
  desnecessária.

## 9. Segurança e acesso

- Sem autenticação no MVP. O acesso é controlado apenas por quem recebe o
  link da aplicação, restrito aos funcionários do setor.
- Essa decisão é reavaliada se o link circular além do público pretendido —
  autenticação (provavelmente algo leve, não um sistema completo de
  cadastro/multiusuário) entra como evolução futura, não como requisito do
  MVP.

## 10. Stack técnica

| Camada | Escolha | Justificativa |
|---|---|---|
| Backend/Framework | Laravel (PHP 8.4) | Perfil de CRUD interno com poucos usuários simultâneos; Eloquent atende bem o modelo relacional; escolha do usuário em 06/10/2026, substituindo Rails (ver seção 12) |
| Banco de dados | **PostgreSQL próprio** (local no dev, no servidor da faculdade em produção) | Relacional, sem dependência de serviço externo nem de tier gratuito; backup diário com `pg_dump`. Neon usado até 30/09/2026 (ver seção 12); Firebase/Firestore descartado por ser NoSQL |
| Frontend/UI | Blade + Livewire (com Alpine.js) | Telas renderizadas no servidor e interativas sem frontend separado (React/Vue) — o equivalente mais próximo do Hotwire usado antes |
| CSS | Tailwind (via Vite) | Padrão do Laravel; Node/npm entram só como ferramenta de build |
| Testes | PHPUnit (em paralelo) | Padrão do Laravel; TDD obrigatório |
| Autenticação | Nenhuma no MVP | Ver seção 9 |
| Containerização | Nenhuma (sem Docker) | Restrição explícita do usuário |
| Automação de tarefas | Makefiles | Escolha explícita do usuário para setup, servidor, migrations, testes etc., em vez de comandos `artisan`/`composer`/`npm` diretos |
| Hospedagem da aplicação | Servidor próprio da faculdade (inicialmente) | nginx + PHP-FPM gerenciados pelo systemd, sem Docker; passo a passo em `docs/deploy.md` |

## 11. Decisões em aberto

- Domínio e certificado HTTPS no servidor da faculdade.

## 12. Histórico de decisões relevantes

- **Supabase → descartado**: plano free pausa o projeto após ~1 semana sem
  uso, exigindo reativação manual — inadequado para uma ferramenta interna de
  uso esporádico.
- **Firebase (Firestore) → descartado**: banco NoSQL orientado a documentos,
  incompatível com o modelo relacional do domínio.
- **Firebase Data Connect → descartado**: embora ofereça Postgres real via
  Cloud SQL, não tem tier gratuito com auto-suspensão; reintroduziria custo e
  gestão de infraestrutura que o projeto busca evitar.
- **Neon → escolhido**: Postgres serverless com auto-resume gratuito;
  capacidade de armazenamento do free tier (0,5 GB) validada como
  amplamente suficiente mesmo em cenários de crescimento (50+
  projetos/semestre por décadas). Decisão sujeita a troca futura.
- **Neon → PostgreSQL próprio (30/09/2026)**: por decisão do usuário, dev,
  testes e produção passam a usar Postgres instalado direto (sem Docker) — a
  suíte de testes caiu de ~1m50s para ~10s sem a latência remota; produção
  fica no servidor da faculdade, com backup por `pg_dump` (`make backup-prod`).
- **Devise/login → adiado**: acesso via link direto é suficiente para o
  público interno pretendido; autenticação só entra se essa premissa mudar.
- **Vitrine de apps ("loja de aplicativos") → adiada**: ideia validada, mas
  fora do escopo do MVP — o gerenciador em si é a entrega inicial.
- **Finalidade → lista fixa com "Outro"**: texto livre gerava variações
  ("TCC", "tcc", "pos"); os valores existentes foram convertidos por uma
  migração (o que não bateu virou "Outro" com o texto original preservado).
- **Busca/ordenação no banco + paginação**: com a busca geral entre
  semestres, filtrar na aplicação deixaria de escalar; a busca usa a extensão
  `unaccent` do PostgreSQL.
- **Deploy → systemd + Puma + proxy reverso**: mais simples que Capistrano
  para um servidor e uma equipe pequena (substituído por nginx + PHP-FPM na
  troca para Laravel); ver `docs/deploy.md`.
- **Etapas (30/09/2026)**: 5 etapas fixas para todo projeto, 4 estados
  (Pendente, Em andamento, Em revisão, Concluída), status geral calculado com
  "Não finalizado" manual; cards dentro do projeto (não colunas no quadro).
  Observação e prazo por etapa descartados pelo usuário.
- **Observação por projeto (06/10/2026)**: campo livre opcional no projeto (não
  por etapa), editável no lugar na janela do projeto e na página dele.
- **Rails → Laravel (06/10/2026)**: por decisão do usuário, a aplicação foi
  reescrita em Laravel 13 + Livewire 4 (PHP 8.4), com o mesmo comportamento,
  o mesmo schema PostgreSQL e a suíte de testes portada para PHPUnit. Como o
  deploy em produção ainda não tinha acontecido, não houve migração de dados.

## 13. Referências

- Levantamento de requisitos detalhado: `docs/requisitos.md`
- Fonte original dos dados: quadro físico "PROJETOS 2026." do setor CITEC
