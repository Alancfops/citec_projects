# Perfis Cliente e Desenvolvedor: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** cadastrar os perfis prontos "Desenvolvedor" e "Cliente". Eles ficam ligados a projetos ("em breve") e não se editam nem se duplicam.

**Architecture:** os perfis são dados em `App\Support\PreviaAcessos::perfis()`. Uma chave nova e opcional, `escopo` (string), marca o perfil ligado a projetos. A tela `UsuariosPermissoes` lê essa chave para mostrar a nota e esconder Editar/Duplicar, e as ações recusam esses perfis no servidor.

**Tech Stack:** Laravel 13, Livewire 4, Tailwind, PHPUnit (`make test`).

**Spec:** `docs/superpowers/specs/2026-11-13-perfis-cliente-desenvolvedor-design.md`

## Global Constraints

- Ids dos perfis: `desenvolvedor` e `cliente`. Nomes: "Desenvolvedor" e "Cliente".
- Nota do cartão: "Vê só os projetos ligados a ele (em breve)."
- Permissões:
  - desenvolvedor: `['observacoes', 'anexos']`
  - cliente: `['observacoes']`
- Cores:
  - cliente: `cinza`
  - desenvolvedor: `roxo`, uma cor nova em `PreviaAcessos::CORES`, `Cores::ETIQUETA` e `Cores::AMOSTRA` (violet do Tailwind)
- A chave `travado` continua significando "Acesso total", só no CITEC.

## Review Focus

- `editarPerfil('cliente')` ou `duplicarPerfil('desenvolvedor')` chamados direto, sem o botão na tela: não podem abrir o painel.
- Uma conta salva com o perfil `desenvolvedor` ou `cliente` precisa ser aceita, e o rótulo do perfil precisa aparecer no menu da conta.
- O texto "Os quatro primeiros vêm prontos" passa a ser "Os seis primeiros".
- `roxo` também precisa ser aceito ao salvar um perfil montado pela CITEC, porque ele entra na lista de cores.

---

### Task 1: Perfis e cor no catálogo

**Files:**
- Modify: `app/Support/PreviaAcessos.php` (`CORES`, `perfis()`)
- Modify: `app/Support/Cores.php` (`ETIQUETA`, `AMOSTRA`)
- Test: `tests/Feature/Telas/UsuariosTest.php`

**Interfaces:**
- Produces: `perfis()` passa a ter 6 itens. Os dois novos têm `'escopo' => 'Vê só os projetos ligados a ele (em breve).'` e `'travado' => false`.

- [ ] **Step 1: Escrever o teste que falha.** Renomear `test_aba_perfis_mostra_os_quatro_perfis_prontos` para `..._seis_...`. A contagem passa a ser 6, e o teste confere que `[data-perfil=desenvolvedor]` e `[data-perfil=cliente]` contêm "em breve".

  Teste novo, `test_conta_com_perfil_desenvolvedor_ou_cliente`: cria uma conta com o perfil `desenvolvedor`, sem erros, e confere `Usuario::find(...)->perfil === 'desenvolvedor'` e `rotuloPerfil()` (ou o método equivalente) `=== 'Desenvolvedor'`.
- [ ] **Step 2: Rodar.** Esperado: FAIL (4 ≠ 6, perfil inválido).
- [ ] **Step 3: Implementar.** Os dois perfis vão em `perfis()`, e `roxo` entra em `CORES`, `ETIQUETA` e `AMOSTRA`.
- [ ] **Step 4: Rodar `UsuariosTest`.** Esperado: PASS.
- [ ] **Step 5: Commit.**

### Task 2: Cartão e ações na tela de perfis

**Files:**
- Modify: `app/Livewire/UsuariosPermissoes.php` (`editarPerfil`, `duplicarPerfil`)
- Modify: `resources/views/livewire/usuarios-permissoes.blade.php` (texto de abertura, cartão)
- Test: `tests/Feature/Telas/UsuariosTest.php`

**Interfaces:**
- Consumes: a chave `escopo` da Task 1.

- [ ] **Step 1: Escrever o teste que falha:** `test_perfis_ligados_a_projetos_nao_se_editam_nem_duplicam`.
  - O cartão `[data-perfil=cliente]` não tem `[wire\:click^=editarPerfil]` nem `[wire\:click^=duplicarPerfil]`.
  - `call('editarPerfil', 'cliente')` e `call('duplicarPerfil', 'desenvolvedor')` deixam `painel` em `null`.
  - A página contém "Os seis primeiros vêm prontos".
- [ ] **Step 2: Rodar.** Esperado: FAIL.
- [ ] **Step 3: Implementar.**
  - `editarPerfil` e `duplicarPerfil` saem cedo quando o perfil tem `escopo`.
  - O cartão mostra a nota `escopo` acima do resumo de permissões e esconde os dois botões.
- [ ] **Step 4: Rodar `make test`.** Esperado: tudo PASS.
- [ ] **Step 5: Commit.**
