# Gerenciador de Projetos — CITEC

Aplicação web interna do setor de Inovação e Tecnologia (**CITEC**) da **CESMAC**. Ela substitui o quadro físico (whiteboard) e a planilha usados para acompanhar os projetos de software feitos a cada semestre pelos alunos, em sua maioria trabalhos de conclusão de curso (TCC).

**Stack:** Laravel 13 (PHP 8.4), Livewire 4, Tailwind e PostgreSQL, sem Docker. Hospedado no servidor da faculdade.

**Estado atual (novembro de 2026):** o MVP está completo e em uso interno. O sistema tem login de verdade, com a conta CESMAC (SSO) para o pessoal da instituição e e-mail e senha para a CITEC e os parceiros de fora. As permissões variam por perfil, e alunos e professoras clientes veem só os próprios projetos. Falta a TI da CESMAC liberar o envio de e-mail pela conta da CITEC em produção (ver [`docs/deploy.md`](docs/deploy.md)).

## Sumário

- [O problema](#o-problema)
- [O que o sistema faz](#o-que-o-sistema-faz)
- [Contas, login e perfis](#contas-login-e-perfis)
- [Modelo de dados](#modelo-de-dados)
- [Stack técnica](#stack-técnica)
- [Como rodar](#como-rodar)
- [Comandos](#comandos)
- [Estrutura do código](#estrutura-do-código)
- [Produção](#produção)
- [Como contribuir](#como-contribuir)
- [Documentação](#documentação)

## O problema

O controle dependia de duas fontes soltas: um quadro físico com os dados de cada projeto e uma planilha separada com o orientador de cada um. A informação ficava espalhada, não sobrava histórico quando o quadro era apagado no semestre seguinte e o status de cada projeto só existia no que estava escrito à mão.

## O que o sistema faz

### Quadro do semestre
- Os projetos são agrupados por semestre (ex.: `2026.2`). O semestre vigente vem da data (jan–jun = `.1`, jul–dez = `.2`) e abre por padrão. Os anteriores ficam como histórico.
- O quadro tem duas visões:
  - **Tabela:** busca, filtros por status e finalidade, ordenação e paginação.
  - **Kanban:** uma coluna por etapa atual, mais a de concluídos. Arrastar o cartão muda as etapas, desde que a conta possa mexer em todas as etapas envolvidas.
- **Busca em todos os semestres**, pelo nome do projeto, do professor cliente ou dos devs, ignorando maiúsculas e acentos.
- **Transferência** de um projeto para outro semestre. O projeto guarda de qual semestre veio.
- **Semestres:** dá para criar o próximo antes da data. Um semestre só pode ser excluído se estiver vazio, se não for o vigente e se nenhum projeto tiver saído dele por transferência.

### Projeto
- Clicar num projeto abre uma janela com dados, etapas, recados, anexos e confirmações do cliente.
- **Etapas:** Requisitos → Prototipagem → Desenvolvimento → Validação → Publicação. Cada uma pode estar Pendente, Em andamento, Em revisão ou Concluída.
  - O status do projeto é **calculado pelas etapas**: Não iniciado, Em andamento ou Concluído. "Não finalizado" é marcado à mão.
  - Concluir uma etapa conclui as anteriores. Reabrir uma etapa reabre as seguintes.
- **Recados (observações):** cada recado mostra o autor, a data e a equipe, com uma etiqueta na cor do perfil. Recado não se edita. Quem escreveu pode remover, e a CITEC remove qualquer um.
- **Anexos:** arquivos (PDF, DOC, DOCX ou ODT, até 20 MB) e links. O arquivo pode ganhar um apelido, e o link, um nome.
- **Confirmações do cliente:** a professora cliente confirma que **validou o protótipo** e que **libera o projeto para apresentação**.
  - Antes de gravar, o sistema pergunta "Você tem certeza?".
  - A confirmação vira um selo e um recado. Só a CITEC pode desfazer.

### Registro de software
- Os projetos concluídos do semestre aparecem na área **Registro**, com tabela ou colunas pela etapa do INPI: Envio da documentação → Análise da documentação e pagamento → Confirmação INPI → Análise do INPI → Registrado.
- A equipe de registro envia o **formulário de registro (.docx)**. O sistema lê os dados, mostra uma prévia e cruza os autores com os devs do projeto antes de gravar.
- O registro tem a própria exportação (CSV, Excel ou PDF), hoje só para a CITEC.
- O formulário tem dados pessoais (CPF, endereço, celular). Por causa da **LGPD**, só a CITEC e a Equipe de registro conseguem vê-lo e baixá-lo.

### Planilhas
- **Importação** das planilhas do setor (CSV ou Excel), com prévia antes de gravar. Linhas do mesmo projeto viram um projeto só, e um projeto que já existe ganha só os alunos e as matrículas que faltam.
- **Exportação** em CSV, Excel ou PDF (com as logos do CESMAC e do CITEC) do que está na tela, com a busca e os filtros aplicados. O sistema avisa quantos projetos vão sair antes de baixar.
- Coluna **"Matrículas":** só aparece para quem pode editar projetos, porque matrícula é dado pessoal.

### Modo apresentação
- Um mural do semestre para a TV da CITEC: só leitura, com troca automática de páginas e recarga ao fim de cada volta. Só o perfil CITEC abre.

### Interface
- Feita primeiro para o celular e ajustada para telas maiores.
- Tema claro e escuro, com botão para alternar.
- A tela de entrar tem o mascote da CITEC, que reage ao que a pessoa digita.

## Contas, login e perfis

Toda conta é criada **à mão pela CITEC**, na tela **Usuários**. Ninguém se cadastra sozinho, e estar ligado a um projeto não cria conta.

### Dois jeitos de entrar

| Conta | Quem usa | Como entra |
|---|---|---|
| **Acadêmica** | Pessoal da CESMAC: professores, equipes, alunos desenvolvedores e professoras clientes | Botão **"Entrar com CESMAC"**. A conta guarda a matrícula ou o usuário CESMAC. O e-mail é opcional e serve só para contato. |
| **Externa** | A conta da CITEC e parceiros de fora | E-mail (de qualquer domínio) e senha. |

### Login com a conta CESMAC (SSO)
1. A pessoa clica em **"Entrar com CESMAC"** e vai para o SSO da instituição.
2. Ela entra lá com a conta CESMAC e volta para o sistema.
3. O sistema confere o retorno (OAuth2 com código de autorização, PKCE S256 e `state` de uso único) e o token (assinatura RS256, emissor e destinatário).
4. A matrícula do token (`sub`) precisa ser a de uma conta ativa criada pela CITEC. Se não for, aparece "Sua conta CESMAC ainda não tem acesso ao gerenciador. Peça à equipe CITEC."

Sem `SSO_CESMAC_CLIENT_ID` configurado, o botão nem aparece.

### Login com e-mail e senha
- A CITEC cria a conta e a pessoa recebe por e-mail uma **senha temporária**, que vale 7 dias. No primeiro acesso, o sistema pede para trocar a senha.
- **"Esqueceu a senha?"** manda um código por e-mail. O código vale 15 minutos e aceita 5 tentativas. Dá para pedir no máximo 3 códigos a cada 10 minutos.
- Depois de 5 senhas erradas, o login fica bloqueado por 1 minuto.
- A senha precisa ter pelo menos 8 caracteres: 4 letras (com pelo menos 1 maiúscula e 1 minúscula) e 4 números. A senha nova não pode ser igual à atual.

### Tela de usuários (só CITEC)
- Criar, editar e **desativar** contas. Uma conta desativada é desconectada na hora e não entra mais, até ser reativada.
- O nome da conta é livre, para a CITEC dar o apelido que quiser.
- A lista mostra o último acesso de cada pessoa.
- A aba **Perfis** mostra o que cada perfil pode fazer. Montar ou editar um perfil ali ainda é uma **prévia**: não fica salvo. Cada conta recebe um dos perfis prontos ou o Personalizado.

### Perfis

O que cada pessoa faz depende do perfil. Cada ação é conferida no servidor, e o que a conta não pode fazer nem aparece na tela.

| Perfil | O que faz |
|---|---|
| **CITEC** | Tudo: criar, editar, excluir e transferir projetos, criar semestres, exportar o registro, gerenciar usuários, abrir o modo apresentação e desfazer confirmações do cliente. Não pode ser alterado, para ninguém se trancar do lado de fora. |
| **Professora de TCC** | Vê o quadro, muda todas as etapas, importa e exporta, escreve recados e anexa. |
| **Equipe de design** | Vê o quadro e muda só as etapas **Requisitos** e **Prototipagem**. Também escreve recados e anexa. |
| **Equipe de registro** | Vê só a área de registro, muda as etapas do registro e envia e baixa o formulário (.docx). Também escreve recados e anexa. |
| **Desenvolvedor** | Vê **só os projetos com a matrícula dele**, no quadro e no registro. Escreve recados e anexa. |
| **Cliente** | Vê **só os projetos com o login dele**. Escreve recados e faz as confirmações do cliente. |
| **Personalizado** | A CITEC liga as permissões uma a uma. Uma conta externa com esse perfil aparece nos recados como **"Visitante"**. |

**Desenvolvedor e Cliente** só podem ser contas acadêmicas. Para ligar uma pessoa a um projeto, a CITEC põe a matrícula ou o usuário dela no campo **"Acesso CESMAC"** do projeto, ou na coluna "Matrículas" da planilha. Vários logins vão separados por vírgula, ponto e vírgula ou quebra de linha. O filtro vale em tudo: quadro, menu de semestres, contagens, busca, registro, link direto para o projeto, anexos e exportação.

## Modelo de dados

```mermaid
classDiagram
    direction LR
    class Quadro {
        semestre: string
    }
    class Projeto {
        nome, professor_cliente, aluno_solicitante
        devs_responsaveis: string[]
        logins_cesmac: string[]
        curso_setor_solicitante, orientador
        finalidade: enum
        status: enum
        etapa_registro: enum
    }
    class Etapa {
        nome: enum
        estado: enum
    }
    class Recado {
        texto, equipe, autor
    }
    class Anexo {
        nome, caminho, url, apelido
    }
    class RegistroSoftware {
        dados lidos do formulário .docx
    }
    class ConfirmacaoCliente {
        tipo: prototipo | apresentacao
        autor
    }
    class Usuario {
        nome, email, login_cesmac
        perfil, permissoes: json
        password, ativo
    }

    Quadro "1" --> "0..*" Projeto
    Projeto "1" --> "5" Etapa
    Projeto "1" --> "0..*" Recado
    Projeto "1" --> "0..*" Anexo
    Projeto "1" --> "0..1" RegistroSoftware
    Projeto "1" --> "0..2" ConfirmacaoCliente
    Usuario "0..1" --> "0..*" Recado : escreve
    Usuario "0..1" --> "0..*" ConfirmacaoCliente : confirma
```

- **Pessoas do projeto** (professor, aluno solicitante, devs e orientador) são nomes guardados no próprio projeto, não cadastros à parte. `devs_responsaveis` e `logins_cesmac` são listas nativas do Postgres (`varchar[]`).
- **`logins_cesmac`** diz quais contas Desenvolvedor e Cliente enxergam o projeto. Tem índice GIN.
- **Recados e confirmações** guardam o autor também como texto, para manter o nome se a conta for apagada.
- **Regras essenciais** ficam repetidas no banco, como restrições CHECK, chaves únicas e chaves estrangeiras.

## Stack técnica

| Camada | Escolha | Por quê |
|---|---|---|
| Backend | Laravel 13 (PHP 8.4) | Sistema interno de cadastro e acompanhamento, com poucos usuários ao mesmo tempo. O Eloquent atende bem o modelo relacional. |
| Banco de dados | PostgreSQL próprio | Instalado direto na máquina e no servidor, sem Docker nem serviço externo. Backup diário com `pg_dump`. |
| Telas | Blade + Livewire 4 (com Alpine.js) | Telas renderizadas no servidor e interativas, sem um frontend separado (React ou Vue). |
| CSS | Tailwind (via Vite) | Padrão do Laravel. Node e npm entram só para compilar. |
| Login | SSO CESMAC (OAuth2 + PKCE, JWT RS256) e e-mail/senha | O pessoal da CESMAC usa a conta institucional. Os parceiros e a CITEC usam senha. |
| Testes | PHPUnit, TDD | Padrão do Laravel. Roda em paralelo. |
| Tarefas | Makefile | Em vez de chamar `artisan`, `composer` e `npm` direto. |
| Hospedagem | Servidor da faculdade | nginx + PHP-FPM, sem Docker ([`docs/deploy.md`](docs/deploy.md)). |

As justificativas completas, incluindo as alternativas descartadas, estão em [`docs/prd.md`](docs/prd.md#10-stack-técnica).

## Como rodar

### Pré-requisitos (Ubuntu/Debian)

- **PostgreSQL 16** local, com um superusuário com o seu nome de usuário do sistema, sem senha, pelo socket:
  ```
  sudo apt install postgresql
  sudo -u postgres createuser -s $USER
  ```
- **PHP 8.4** com as extensões `pdo_pgsql`, `mbstring`, `intl`, `zip` e `gd`, mais o [Composer](https://getcomposer.org/download/).
  - A versão exata está em `.tool-versions`.
  - Com [asdf](https://asdf-vm.com), `asdf install php` compila essa versão.
  - Também serve o PHP do sistema ou do PPA `ondrej/php`, desde que seja a mesma versão.
- **Node.js** (versão em `.tool-versions`), só para compilar o CSS.

### Primeira vez

```
make install   # (ou só `make`) composer, npm, .env, CSS e o banco com dados de exemplo
make start     # servidor em http://localhost:3001 (Laravel + Vite recompilando o CSS ao salvar)
```

O `make install` roda o `make db-setup`. Ele cria o banco se preciso, aplica as migrações e carrega dados fictícios: 3 semestres (2025.2, 2026.1 e 2026.2) e uns 28 projetos em todas as etapas. Pode repetir sem duplicar nada.

### Contas de exemplo

| Conta | Como entrar |
|---|---|
| `citec@cesmac.edu.br` (CITEC) | Senha `citec12345` |
| `contato@parceiro.com.br` (externa) | Senha `citec12345` |
| Contas acadêmicas de exemplo | No ambiente local, a tela de login mostra um **"Entrar como"** para entrar com qualquer conta ativa sem passar pelo SSO. Em produção ele não existe (a rota responde 404). |

### Configuração (`.env`)

O `make` gera o `.env` a partir do `.env.example`.

- **Banco:** `citec_development`. Os testes usam `citec_test` e `citec_test_test_N`, um por processo. Se o Postgres não estiver na porta 5432, ajuste `DB_PORT`. Os testes usam o mesmo `.env` e só trocam o nome do banco (`phpunit.xml`).
- **E-mail** (senha temporária e código de "esqueci a senha"):
  - Por padrão `MAIL_MAILER=log`, e os e-mails vão para `storage/logs/laravel.log`.
  - Para receber de verdade no desenvolvimento, dá para usar um SMTP como o Resend.
- **SSO CESMAC:**
  - `SSO_CESMAC_CLIENT_ID` liga o botão "Entrar com CESMAC"; sem ele, o botão nem aparece.
  - O endereço de retorno (`http://localhost:3001/login/cesmac/retorno` no desenvolvimento) precisa estar cadastrado no SSO.
  - `SSO_CESMAC_ISSUER` já vem com o emissor do SSO da CESMAC.

## Comandos

| Comando | O que faz |
|---|---|
| `make install` | Prepara tudo: pacotes, `.env`, CSS e banco de exemplo |
| `make start` | Sobe o servidor de desenvolvimento na porta 3001 |
| `make db-setup` | Só o banco: migrações e dados de exemplo |
| `make migrate` | Aplica migrações novas (rode depois de puxar mudanças que tragam migrações) |
| `make test` | Roda a suíte em paralelo |
| `make lint` | Confere o estilo do código PHP (Laravel Pint) |
| `make assets` | Prepara a produção: pacotes PHP sem os de desenvolvimento, CSS e JS compilados e caches do Laravel |
| `make migrate-prod` | Aplica as migrações no banco de produção |
| `make backup-prod` | Backup do banco de produção (`pg_dump`), apagando os com mais de 14 dias |
| `php artisan usuarios:criar-citec <email> "<nome>"` | Cria uma conta CITEC e manda a senha temporária por e-mail. O e-mail precisa ser `@cesmac.edu.br`. |

## Estrutura do código

| Onde | O quê |
|---|---|
| `app/Models` | Regras de negócio: status calculado, busca, escopos de visibilidade, validação e confirmações |
| `app/Livewire` | As telas e os componentes da janela do projeto |
| `app/Support` | Catálogo de permissões e perfis (`PreviaAcessos`) e cliente do SSO (`SsoCesmac`) |
| `app/Planilhas` | Importação e exportação (CSV, Excel e PDF) |
| `app/Registro` | Leitura do formulário de registro (.docx) e cruzamento de autores |
| `app/Http/Controllers` | Login CESMAC, anexos, exportação e "Entrar como" |
| `resources/views` | Views Blade (`livewire/` para as telas, mais `partials/`, `projetos/`, `etapas/` e outras) |
| `resources/css/app.css` | Tema (cores, modo escuro) e classes dos componentes |
| `database/migrations` | Esquema do banco, com as restrições |
| `tests/Feature` | Testes de modelo (`Models/`), de tela (`Telas/`), de registro (`Registro/`) e de planilhas |

## Produção

Servidor da faculdade, com nginx + PHP-FPM + PostgreSQL e sem Docker. O passo a passo está em [`docs/deploy.md`](docs/deploy.md): primeira instalação, `.env` de produção (e-mail institucional e SSO), PHP-FPM, nginx, migrações, atualização e backup.

## Como contribuir

- **Branches:** a base é a `develop`. Crie a sua a partir dela (`git switch develop && git pull && git switch -c feat/<nome>`) e abra o pull request de volta para a `develop`. A `main` só recebe a `develop` em marcos estáveis.
- **Antes do PR:** `make test` e `make lint` precisam passar.
- **Testes primeiro:** cada mudança no backend vem com teste. Os testes de tela (`tests/Feature/Telas`) conferem o HTML por seletor CSS. Se um teste quebrar só porque o markup mudou de propósito, ajuste o teste no mesmo PR.
- **Permissões:** uma ação nova precisa ser conferida em três lugares: o `authorize` na ação, o painel permitido e o `@can` na view.
- **Frontend:** a paleta da marca, as regras mobile-first e os padrões de componente estão em [`.claude/skills/frontend-citec/SKILL.md`](.claude/skills/frontend-citec/SKILL.md), com tradução em [`docs/traducoes/skills/frontend-citec.md`](docs/traducoes/skills/frontend-citec.md).
- **Claude Code:** o repositório traz agentes e skills em `.claude/` (ex.: `frontend-dev` e `backend-dev`).

## Documentação

| Documento | Conteúdo |
|---|---|
| [`docs/requisitos.md`](docs/requisitos.md) | Requisitos e histórico de decisões |
| [`docs/prd.md`](docs/prd.md) | Documento de produto e justificativas da stack |
| [`docs/deploy.md`](docs/deploy.md) | Instalação e atualização no servidor |
| [`docs/superpowers/specs/`](docs/superpowers/specs/) | Desenho de cada funcionalidade |
| [`docs/superpowers/plans/`](docs/superpowers/plans/) | Planos de implementação |
| [`docs/figma/`](docs/figma/) | Telas de referência |
