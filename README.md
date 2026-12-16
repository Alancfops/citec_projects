# Gerenciador de Projetos — CITEC

Aplicação web interna do setor de Inovação e Tecnologia (**CITEC**) da **CESMAC**. Ela substitui o quadro físico (whiteboard) e a planilha usados para acompanhar os projetos de software feitos a cada semestre pelos alunos, em sua maioria trabalhos de conclusão de curso (TCC).

**Stack:** Laravel 13 (PHP 8.4), Livewire 4, Tailwind e PostgreSQL. Em produção, o Coolify (build pack Railpack) atrás da Cloudflare ([`docs/deploy.md`](docs/deploy.md)); no desenvolvimento, sem Docker.

**Estado atual (dezembro de 2026):** o MVP está completo e pronto para a primeira subida em produção. O sistema tem login de verdade, com a conta CESMAC (SSO) para o pessoal da instituição e e-mail e senha para a CITEC e os parceiros de fora. As permissões variam por perfil, e alunos e professoras clientes veem só os próprios projetos. Em produção, os e-mails saem pelo Resend, de um endereço do domínio do sistema.

## Sumário

- [O problema](#o-problema)
- [O que o sistema faz](#o-que-o-sistema-faz)
- [Contas, login e perfis](#contas-login-e-perfis)
- [Modelo de dados](#modelo-de-dados)
- [Rodar localmente](#rodar-localmente)
- [Produção (primeira subida)](#produção-primeira-subida)
- [Stack técnica](#stack-técnica)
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
- **Etapas:** Requisitos → Prototipagem → Desenvolvimento → Validação. Cada uma pode estar Pendente, Em andamento, Em revisão ou Concluída. A publicação deixou de ser etapa (14/12/2026) e é acompanhada na aba Publicações.
  - O status do projeto é **calculado pelas etapas**: Não iniciado, Em andamento ou Concluído. "Não finalizado" é marcado à mão.
  - Concluir uma etapa conclui as anteriores. Reabrir uma etapa reabre as seguintes.
- **Recados (observações):** cada recado mostra o autor, a data e a equipe, com uma etiqueta na cor do perfil. Recado não se edita. Quem escreveu pode remover, e a CITEC remove qualquer um.
- **Anexos:** arquivos (PDF, DOC, DOCX ou ODT, até 20 MB; `.zip` do código-fonte, ligado ao hash, até 30 MB) e links. O arquivo pode ganhar um apelido, e o link, um nome.
- **Confirmações do cliente:** a professora cliente confirma que **validou o protótipo** e que **libera o projeto para apresentação**.
  - Antes de gravar, o sistema pergunta "Você tem certeza?".
  - A confirmação vira um selo e um recado. Só a CITEC pode desfazer.

### Registro de software (fora da primeira versão)
- Desde 04/12/2026, a primeira versão em produção vai **sem o registro de software**: a área de registro com as etapas do INPI, o certificado, o formulário do NIT, a API do Hub de Aplicativos e as Fotos do Hub.
- O código está guardado na branch `feat/registro`. As tabelas e colunas do registro continuam no banco, sem uso, para o registro voltar só com um merge.

### Planilhas
- **Importação** das planilhas do setor (CSV ou Excel), com prévia antes de gravar. Aceita tanto a planilha da CITEC quanto a da professora de TCC, sem exigir um modelo padrão: as colunas são reconhecidas pelo nome.
  - Linhas do mesmo projeto viram um projeto só, e um projeto que já existe ganha só o que falta (alunos, matrículas, dados vazios), sem sobrescrever.
  - Linha incompleta não é erro: entra na lista **"Ainda faltando dados"** dizendo o que falta.
  - **Nome do app:** a planilha da CITEC chega primeiro (com a ideia do projeto) e o nome do app vem depois, em qualquer uma das duas. O projeto é encontrado pelo nome ou pelo nome do app, que é único no semestre.
- **Exportação** em CSV, Excel ou PDF (com as logos do CESMAC e do CITEC) do que está na tela, com a busca e os filtros aplicados. O sistema avisa quantos projetos vão sair antes de baixar.
- Coluna **"Matrículas":** só aparece para quem pode editar projetos, porque matrícula é dado pessoal.

### Publicações
- Aba só do perfil CITEC com os projetos **concluídos** de todos os semestres: como cada um saiu no **Android**, no **iOS** e na **Web** (Sim, Não, Não publicável, Recusado com motivo, Incompatível com motivo, Suspenso, Abandonado, Doado, Aguardando teste) e o **registro no INPI** (Solicitado, Registrado com o número, Não registrável).
- Clicar no projeto abre o detalhe por cima da própria aba (com um link "Abrir no quadro" para editar).
- Filtro por semestre e busca pelo nome. Exportação em Excel e em PDF com as logos do CESMAC e da CITEC.
- Projeto reaberto sai da aba, mas os dados ficam guardados e voltam quando ele concluir de novo.
- **Hash:** projeto concluído ganha um campo de hash (consulta interna, só a CITEC preenche), e o filtro "Concluídos sem hash" do quadro mostra os que ainda faltam.

### Modo apresentação
- Um mural do semestre para a TV da CITEC: só leitura, com troca automática de páginas e recarga ao fim de cada volta. Só o perfil CITEC abre.

### Interface
- Feita primeiro para o celular e ajustada para telas maiores.
- Tema claro e escuro, com botão para alternar.
- A tela de entrar tem o mascote da CITEC, que reage ao que a pessoa digita.

## Contas, login e perfis

Toda conta é criada **à mão pela CITEC**, na tela **Usuários**. Ninguém se cadastra sozinho, e estar ligado a um projeto não cria conta. Existe **uma única conta CITEC** (a do e-mail do setor), criada no servidor pelo comando `usuarios:criar-citec` (ver [`docs/deploy.md`](docs/deploy.md)); só ela gerencia usuários.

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

### Login com e-mail e senha
- A CITEC cria a conta e a pessoa recebe por e-mail uma **senha temporária**, que vale 7 dias. No primeiro acesso, o sistema pede para trocar a senha.
- **"Esqueceu a senha?"** manda um código por e-mail. O código vale 15 minutos e aceita 5 tentativas. Dá para pedir no máximo 3 códigos a cada 10 minutos.
- Depois de 5 senhas erradas, o login fica bloqueado por 1 minuto; há também limites por e-mail (10 erros em 15 minutos) e por endereço de rede (30 em 15 minutos). O código por e-mail aceita no máximo 5 pedidos por hora.
- A senha precisa ter pelo menos 8 caracteres: 4 letras (com pelo menos 1 maiúscula e 1 minúscula) e 4 números. A senha nova não pode ser igual à atual.

### Tela de usuários (só CITEC)
- Criar, editar, **desativar** e **excluir** contas. Uma conta desativada é desconectada na hora e não entra mais, até ser reativada.
- O nome da conta é livre, para a CITEC dar o apelido que quiser.
- A lista mostra o último acesso de cada pessoa.
- A aba **Perfis** mostra o que cada perfil pode fazer. Montar ou editar um perfil ali ainda é uma **prévia**: não fica salvo. Cada conta recebe um dos perfis prontos ou o Personalizado.

### Perfis

O que cada pessoa faz depende do perfil. Cada ação é conferida no servidor, e o que a conta não pode fazer nem aparece na tela.

| Perfil | O que faz |
|---|---|
| **CITEC** | Tudo: criar, editar, excluir e transferir projetos, criar semestres, gerenciar usuários, abrir o modo apresentação e desfazer confirmações do cliente. Não pode ser alterado, para ninguém se trancar do lado de fora. |
| **Professora de TCC** | Cria, edita e exclui projetos (é quem alimenta o quadro), muda todas as etapas, importa e exporta, escreve recados e anexa. O **hash** e as **matrículas** só a CITEC preenche. |
| **Equipe de design** | Vê o quadro e muda só as etapas **Requisitos** e **Prototipagem**. Pode **passar o projeto para Desenvolvimento** (só iniciar: de Pendente para Em andamento, pelo seletor ou arrastando para a coluna), sem concluir, revisar ou voltar o Desenvolvimento nem mexer na Validação. Também escreve recados e anexa. |
| **Desenvolvedor** | Vê **só os projetos com a matrícula dele**. Escreve recados e anexa. |
| **Cliente** | Vê **só os projetos com o login dele**. Escreve recados e faz as confirmações do cliente. "Validei o protótipo" passa para Desenvolvimento o projeto que ainda não chegou lá (desfazer não volta as etapas). |
| **Personalizado** | A CITEC liga as permissões uma a uma (inclusive "Iniciar o Desenvolvimento"). Uma conta externa com esse perfil aparece nos recados como **"Visitante"**. |

**Desenvolvedor e Cliente** só podem ser contas acadêmicas. Para ligar uma pessoa a um projeto, só a CITEC põe a matrícula ou o usuário dela no campo **"Acesso CESMAC"** do projeto, ou na coluna "Matrículas" da planilha. Vários logins vão separados por vírgula, ponto e vírgula ou quebra de linha. O filtro vale em tudo: quadro, menu de semestres, contagens, busca, link direto para o projeto, anexos e exportação.

## Modelo de dados

```mermaid
classDiagram
    direction LR
    class Quadro {
        semestre: string
    }
    class Projeto {
        nome, nome_app, professor_cliente, aluno_solicitante
        devs_responsaveis: string[]
        logins_cesmac: string[]
        curso_setor_solicitante, orientador
        finalidade: enum
        status: enum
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
    Projeto "1" --> "0..2" ConfirmacaoCliente
    Usuario "0..1" --> "0..*" Recado : escreve
    Usuario "0..1" --> "0..*" ConfirmacaoCliente : confirma
```

- **Pessoas do projeto** (professor, aluno solicitante, devs e orientador) são nomes guardados no próprio projeto, não cadastros à parte. `devs_responsaveis` e `logins_cesmac` são listas nativas do Postgres (`varchar[]`).
- **`logins_cesmac`** diz quais contas Desenvolvedor e Cliente enxergam o projeto. Tem índice GIN.
- **Recados e confirmações** guardam o autor também como texto, para manter o nome se a conta for apagada.
- **Regras essenciais** ficam repetidas no banco, como restrições CHECK, chaves únicas e chaves estrangeiras.

## Rodar localmente

Pré-requisitos: PHP 8.4 (versão no `.tool-versions`) com `pdo_pgsql`, `zip` e `gd`; Composer; Node/npm; PostgreSQL 16 na porta 5432. Sem Docker.

```bash
make install   # dependências, .env a partir do .env.example, banco com dados de exemplo
make start     # http://localhost:3001
make test      # suíte em paralelo
```

## Produção (primeira subida)

Coolify com build pack Railpack, atrás da Cloudflare; passo a passo em [`docs/deploy.md`](docs/deploy.md). A `main` vai **sem** `Dockerfile`/`.dockerignore`/`docker/` (esses ficam só na `develop`).

- O banco começa **vazio**: as migrações rodam sozinhas na subida do container e não há dados de exemplo.
- A conta CITEC é criada uma vez, no terminal do container: `php artisan usuarios:criar-citec <email do setor> "CITEC" --senha` (a senha é digitada duas vezes, sem aparecer).
- No primeiro acesso, o semestre vigente é criado sozinho; a CITEC cria as outras contas e importa as planilhas.

## Stack técnica

| Camada | Escolha | Por quê |
|---|---|---|
| Backend | Laravel 13 (PHP 8.4) | Sistema interno de cadastro e acompanhamento, com poucos usuários ao mesmo tempo. O Eloquent atende bem o modelo relacional. |
| Banco de dados | PostgreSQL próprio | Instalado direto na máquina de desenvolvimento; em produção, um banco PostgreSQL do Coolify, com backup agendado. |
| Telas | Blade + Livewire 4 (com Alpine.js) | Telas renderizadas no servidor e interativas, sem um frontend separado (React ou Vue). |
| CSS | Tailwind (via Vite) | Padrão do Laravel. Node e npm entram só para compilar. |
| Login | SSO CESMAC (OAuth2 + PKCE, JWT RS256) e e-mail/senha | O pessoal da CESMAC usa a conta institucional. Os parceiros e a CITEC usam senha. |
| Testes | PHPUnit, TDD | Padrão do Laravel. Roda em paralelo. |
| Hospedagem | Coolify + Cloudflare | Build pack Railpack (FrankenPHP; `Caddyfile`, `php.ini`, `start-container.sh` na raiz) e um PostgreSQL; deploy a cada push em `main`, com as migrações rodando na subida. |

As justificativas completas, incluindo as alternativas descartadas, estão em [`docs/prd.md`](docs/prd.md#10-stack-técnica).

## Documentação

| Documento | Conteúdo |
|---|---|
| [`docs/requisitos.md`](docs/requisitos.md) | Requisitos e histórico de decisões |
| [`docs/prd.md`](docs/prd.md) | Documento de produto e justificativas da stack |
| [`docs/deploy.md`](docs/deploy.md) | Arquitetura (backend e frontend) e deploy no Coolify com Cloudflare |
| [`docs/superpowers/specs/`](docs/superpowers/specs/) | Desenho de cada funcionalidade |
| [`docs/superpowers/plans/`](docs/superpowers/plans/) | Planos de implementação |
| [`docs/figma/`](docs/figma/) | Telas de referência |
