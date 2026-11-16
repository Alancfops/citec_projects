# Login acadêmico e externo: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** criar contas acadêmicas (um campo, "Usuário CESMAC ou matrícula", que entram pelo SSO) e externas (email de qualquer domínio, com senha). A tela de login muda os textos. O PKCE fica fora.

**Architecture:** a coluna `usuarios.login_cesmac` substitui `usuario_cesmac` e `matricula`. O tipo de conta vem dela: com `login_cesmac`, a conta é acadêmica; sem ele, é externa e `usaSenha()` devolve true. A conta CITEC nunca tem `login_cesmac`. O formulário de usuário ganha a escolha `acesso` (`academico` | `externo`), que só existe no formulário.

**Tech Stack:** Laravel 13, Livewire 4, PostgreSQL, PHPUnit (`make test`).

**Spec:** `docs/superpowers/specs/2026-11-13-login-academico-externo-design.md`

## Global Constraints

- Branch `feat/sso-cesmac`. Não editar a migration de 10/11: uma migration nova faz a troca de colunas.
- `login_cesmac`: `varchar(60)`, nullable, unique. Gravado em minúsculas e sem espaços nas pontas, aceitando só `^[a-z0-9._-]+$`.
- O email aceita qualquer domínio e continua único quando preenchido.
- O PKCE não entra: `SsoCesmac` e `LoginCesmacController` ficam como estão. Só o controller passa a buscar pela coluna nova, através de `Usuario::porLoginCesmac`.

## Review Focus

- A migration com uma conta que tem `usuario_cesmac` e `matricula` diferentes: fica o `usuario_cesmac`. O `down()` volta tudo para `usuario_cesmac`.
- Conta acadêmica tentando entrar com email e senha: a resposta tem que ser igual à de uma conta que não existe.
- Conta CITEC com o campo acadêmico preenchido por adulteração do formulário: é recusada.
- Trocar uma conta de acadêmica para externa sem email: o formulário dá erro e nada é gravado.
- Conta de parceiro com email `@gmail.com`: é aceita e recebe a senha.

---

### Task 1: Coluna única e tipo de conta no modelo

**Files:**
- Create: `database/migrations/2026_11_13_120000_unifica_login_cesmac_em_usuarios.php`
- Modify: `app/Models/Usuario.php`, `database/seeders/DadosExemploSeeder.php`
- Test: `tests/Feature/Models/UsuarioTest.php`, `tests/Feature/SeedersTest.php`

**Interfaces:**
- Produces:
  - `Usuario::usaSenha(): bool`, que é `login_cesmac === null`.
  - `Usuario::porLoginCesmac(?string): ?Usuario`, que busca só em `login_cesmac`.
  - O mutator `setLoginCesmacAttribute`.
  - `criar()` e `atualizar()` passam a decidir a senha por `usaSenha()`, e não mais por `ehCitec()`.
  - `$fillable` troca as duas colunas antigas por `login_cesmac`.

- [ ] **Step 1: Testes que falham.**
  - **Busca pelo login:** `porLoginCesmac(' Maria.Lima ')` acha a conta com `login_cesmac = 'maria.lima'`.
  - **Contas externas:** uma conta não-CITEC sem `login_cesmac` é externa. `criar()` manda `SenhaTemporaria` para um email `@gmail.com`, e `usaSenha()` é true.
  - **Acadêmica → externa:** `atualizar(['login_cesmac' => null, 'email' => ...])` manda a senha.
  - **Externa → acadêmica:** apaga `password`.
  - **Seeder:** as contas de exemplo que não são CITEC têm `login_cesmac`, e existe uma conta externa de parceiro.
  - **Ajuste de testes antigos:** os testes que usam as colunas antigas passam a usar `login_cesmac`.
- [ ] **Step 2: Rodar `make test`.** Esperado: FAIL nos testes novos e nos ajustados.
- [ ] **Step 3: Implementar.**
  - **Migration:**
    - `up()`: `add login_cesmac` → `update set login_cesmac = coalesce(usuario_cesmac, matricula)` → `drop` das duas.
    - `down()`: o inverso, com `login_cesmac` indo para `usuario_cesmac`.
  - **Modelo e seeder:** ajustar os dois.
- [ ] **Step 4: Rodar `make test`.** Esperado: os testes do modelo e do seeder passam. Os de tela podem falhar, e a Task 2 trata deles.
- [ ] **Step 5: Commit.**

### Task 2: Cadastro de usuário (Acadêmico / Externo)

**Files:**
- Modify: `app/Livewire/UsuariosPermissoes.php`, `resources/views/livewire/usuarios-permissoes.blade.php`
- Test: `tests/Feature/Telas/UsuariosTest.php`

**Interfaces:**
- Consumes: os itens da Task 1.
- Produces: `formUsuario` = `{editando, nome, acesso, login_cesmac, email, perfil, permissoes}`.

- [ ] **Step 1: Testes que falham.**
  - **Acadêmico:** a conta acadêmica é criada só com `login_cesmac`, sem email. O aviso é "… já pode entrar pelo login acadêmico."
  - **Externo:** a conta externa é criada com `parceiro@empresa.com.br` e recebe a senha.
  - **Erros:** acadêmico sem campo dá o erro "Informe o usuário CESMAC ou a matrícula." Externo sem email dá "Informe o email. A pessoa entra com ele."
  - **CITEC:** o perfil CITEC força `acesso = externo`. Com `acesso = academico` ele dá erro.
  - **Login repetido:** um `login_cesmac` repetido dá "Esse login CESMAC já está em outra conta."
  - **Edição:** abre com o `acesso` certo.
  - **Lista:** mostra o login CESMAC, ou o email quando não tem.
- [ ] **Step 2: Rodar.** Esperado: FAIL.
- [ ] **Step 3: Implementar.**
  - **Escolha do tipo:** dois botões de rádio, "Acadêmico (conta CESMAC)" e "Externo (parceria, com senha)".
  - **Campos:** o campo único ou o email aparecem conforme a escolha. Para acadêmico, o email continua opcional, como contato.
  - **Ao salvar:** grava `login_cesmac = null` se for externo.
  - **Remoções:** sai a regra do domínio acadêmico.
  - **Exemplos dos campos:**
    - email: `nome@exemplo.com`
    - campo único: `nome.sobrenome ou 20261234`
- [ ] **Step 4: Rodar `make test`.** Esperado: PASS.
- [ ] **Step 5: Commit.**

### Task 3: Textos da tela de login

**Files:**
- Modify: `resources/views/livewire/entrar.blade.php`, `app/Livewire/Entrar.php` (comentários), `app/Http/Controllers/LoginCesmacController.php` (mensagens)
- Test: `tests/Feature/Telas/LoginTest.php`, `tests/Feature/Telas/LoginCesmacTest.php`

- [ ] **Step 1: Testes que falham.**
  - O link `#entrar-cesmac` diz "Login acadêmico".
  - O cartão de email traz "Parceiros e equipe CITEC", e o exemplo é `nome@exemplo.com`.
  - Uma conta externa de parceiro entra com email e senha.
  - Uma conta acadêmica com email e senha recebe a mesma mensagem de conta inexistente.
- [ ] **Step 2: Rodar.** Esperado: FAIL.
- [ ] **Step 3: Implementar.** Ajustar os textos. A mensagem `INDISPONIVEL` passa a dizer "O login acadêmico ainda não está disponível."
- [ ] **Step 4: Rodar `make test`.** Esperado: PASS.
- [ ] **Step 5: Commit.**
