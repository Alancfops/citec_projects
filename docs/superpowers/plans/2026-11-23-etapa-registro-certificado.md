# Etapa Registro + certificado do INPI — Plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Objetivo:** mostrar, no cartão "Etapas" da janela do projeto, uma linha "Registro de software" só de leitura com as fases do INPI e, na fase Registrado, o certificado de registro (enviar e trocar para quem muda o registro; baixar para quem vê o projeto).

**Arquitetura:** o certificado é um `Anexo` comum apontado por `projetos.certificado_anexo_id`. Um componente Livewire novo, `RegistroNoProjeto`, desenha a linha Registro e o bloco do certificado. Ele é renderizado dentro de `livewire/etapas-projeto.blade.php`, logo depois da lista de etapas, e por isso aparece nas duas janelas (Desenvolvimento e Registro usam o mesmo `quadro/painel.blade.php`).

**Stack:** Laravel 13, Livewire 4, PHP 8.4, PostgreSQL 16, Tailwind, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-23-etapa-registro-certificado-design.md`. A prévia aprovada pelo usuário está em `.superpowers/brainstorm/1493463-1795462910/content/etapa-registro.html`. **O frontend deve seguir essa prévia.**

## Restrições globais
- Textos de interface em português, iguais aos da prévia: "Registro de software", "Começa quando o projeto for concluído.", "Aguardando", "✓ Registrado", "Ver no Registro →", "Certificado de registro", "Enviar certificado", "(PDF ou documento, até 20 MB)", "Certificado ainda não enviado.", "Baixar", "Trocar".
- Formatos e limite iguais aos de `Anexo` (`Anexo::EXTENSOES`, `Anexo::MAXIMO_KB`, `Anexo::mensagens()`).
- Permissões: enviar ou trocar o certificado exige `mudar_etapas_registro`. Ver e baixar exige apenas ver o projeto (`visivelPara`).
- As fases não mudam pela janela: a linha Registro é só leitura.
- O contador "X de 5 concluídas" continua contando só as etapas de desenvolvimento.
- **Mobile-first, pedido explícito do usuário:** tudo precisa funcionar em 360px de largura, sem rolagem horizontal, com alvos de toque de pelo menos 40px e com os botões do certificado quebrando para baixo do nome do arquivo em telas estreitas.

## Pontos de atenção na revisão
1. Uma conta com a permissão `anexos` mas sem `mudar_etapas_registro` (por exemplo, Desenvolvedor) consegue remover, substituir ou apelidar o certificado pela lista de Anexos. Isso precisa ser bloqueado: teste na Task 2.
2. Remover o anexo do certificado (por quem pode) deixa `certificado_anexo_id` nulo e a tela volta a mostrar "Enviar certificado": teste na Task 1 (`nullOnDelete`).
3. Projeto concluído com `etapa_registro` nulo mostra "Envio da documentação" como fase atual: teste na Task 3.
4. Mudar a fase na área de Registro com a janela aberta atualiza a linha: teste na Task 3 (evento).
5. Nome de arquivo longo não estoura a largura no celular: verificação visual na Task 4.

---

### Task 1: Dados + ação de enviar/trocar o certificado (backend-dev)

**Arquivos:**
- Criar: `database/migrations/2026_11_23_120000_adiciona_certificado_aos_projetos.php`
- Alterar: `app/Models/Projeto.php`
- Testes: `tests/Feature/Models/CertificadoRegistroTest.php`

**Interfaces produzidas:**
- Coluna `projetos.certificado_anexo_id` (bigint nullable, FK para `anexos.id`, `nullOnDelete`).
- `Projeto::certificado(): BelongsTo` (Anexo, via `certificado_anexo_id`).
- `Projeto::guardarCertificado(UploadedFile $arquivo): Anexo`. Sem certificado, cria um anexo com `anexarArquivo()` e aponta a coluna para ele. Com certificado, chama `substituirArquivo()` no anexo atual, mantendo o mesmo id (o arquivo antigo sai do disco).
- `Projeto::faseRegistroAtual(): ?string`. Devolve `null` se `status !== 'concluido'`; caso contrário, `etapa_registro ?? Projeto::ETAPAS_REGISTRO[0]`.
- `Anexo::ehCertificadoRegistro(): bool`.

- [ ] Testes que falham:
  - `test_guardar_certificado_cria_anexo_e_aponta_o_projeto`: depois da chamada, `certificado_anexo_id` é o id do anexo e o arquivo existe em `Storage::fake('local')`.
  - `test_guardar_de_novo_substitui_o_mesmo_anexo_e_apaga_o_arquivo_antigo`: o id é o mesmo, há 1 anexo e o caminho antigo não existe mais.
  - `test_apagar_o_anexo_limpa_o_certificado`: `certificado_anexo_id` fica `null`.
  - `test_fase_registro_atual`: devolve `null` para projeto em andamento, `envio_documentacao` para concluído com `etapa_registro` nulo e `analise_inpi` quando é o valor gravado.
  - `test_eh_certificado_registro`: verdadeiro para o certificado e falso para outro anexo.
- [ ] Rodar e ver os testes falharem; implementar; `make test` passando.

### Task 2: Componente `RegistroNoProjeto` (classe) + proteção na lista de anexos (backend-dev)

**Arquivos:**
- Criar: `app/Livewire/RegistroNoProjeto.php` e uma view mínima `resources/views/livewire/registro-no-projeto.blade.php`, que o frontend refaz na Task 4.
- Alterar: `app/Livewire/AnexosProjeto.php` (`remover`, `substituir`, `apelidar`, `salvarApelido`).
- Testes: `tests/Feature/Telas/RegistroNoProjetoTest.php`, mais casos novos em `tests/Feature/Telas/AnexosTest.php`.

**Interfaces:**
- Consome a Task 1.
- Produz `RegistroNoProjeto`, com:
  - `#[Locked] public Projeto $projeto`;
  - `public $arquivo` (upload, `WithFileUploads`);
  - `updatedArquivo()`: `authorize('mudar_etapas_registro')`, valida com `Anexo::regrasArquivo` e as mensagens de `Anexo`, chama `guardarCertificado` e dispara `certificado-registro-enviado`;
  - `#[On('registro-alterado')] atualizar()`.
- `render()` passa para a view: `$fase` (`faseRegistroAtual()`), `$fases` (`Projeto::ROTULOS_ETAPA_REGISTRO`), `$certificado` (?Anexo), `$podeEnviar` (`Gate::allows('mudar_etapas_registro')`) e `$veRegistro` (`Gate::allows('ver_registro')`).
- `AnexosProjeto` escuta `certificado-registro-enviado` (igual a `formulario-registro-enviado`) para redesenhar a lista.
- `AnexosProjeto`: se o anexo for o certificado, `remover`, `substituir` e `apelidar` exigem também `mudar_etapas_registro` (403).
- `RegistroProjetos`, onde a fase muda: disparar `registro-alterado` depois de mudar a etapa.

- [ ] Testes que falham:
  - CITEC envia um PDF: o certificado é gravado e o evento é disparado.
  - Um Cliente ou Desenvolvedor ligado ao projeto chama `updatedArquivo`: 403.
  - Arquivo `.exe` ou acima de 20 MB: erro com a mensagem de `Anexo::mensagens`.
  - Um Desenvolvedor (tem `anexos`) tenta `remover` ou `substituir` o certificado em `AnexosProjeto`: 403, e o anexo continua lá. O mesmo Desenvolvedor remove um anexo comum: funciona.
  - Mudar a fase em `RegistroProjetos` dispara `registro-alterado`.
- [ ] Implementar; `make test` passando.

### Task 3: Renderização e conteúdo (backend-dev, testes de tela)

A view mínima da Task 2 já precisa conter os textos abaixo; a Task 4 só refaz o visual.

- [ ] Testes em `RegistroNoProjetoTest`:
  - Projeto em andamento: aparecem "Começa quando o projeto for concluído." e "Aguardando"; nenhuma fase listada.
  - Concluído com `etapa_registro` nulo: as 5 fases aparecem e "Envio da documentação" está marcada como atual (`aria-current="step"`).
  - `analise_inpi`: as 3 anteriores aparecem como concluídas e a atual é "Análise do INPI"; o bloco de certificado não aparece.
  - `registrado`, sem certificado, conta CITEC: aparece "Enviar certificado". Conta Cliente: aparece "Certificado ainda não enviado.".
  - Com certificado: o link "Baixar" aponta para `route('anexos.show', $anexo)` para todos; "Trocar" só aparece para quem tem `mudar_etapas_registro`.
  - Fase volta de `registrado` para `analise_inpi` com certificado: o bloco do certificado continua aparecendo.
  - "Ver no Registro →" aparece com `ver_registro` e aponta para `route('quadros.registro', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id])`.
  - `RegistroNoProjeto` aparece na janela aberta pelo quadro e na aberta pelo registro (teste nos dois painéis).
- [ ] Incluir `<livewire:registro-no-projeto :projeto="$projeto" :key="'registro-no-projeto-'.$projeto->id" />` em `livewire/etapas-projeto.blade.php`, depois do `</ol>`.
- [ ] `make test` passando. Commit da parte de backend.

### Task 4: Visual (frontend-dev)

**Arquivos:**
- Alterar: `resources/views/livewire/registro-no-projeto.blade.php`.
- Alterar: `resources/views/livewire/anexos-projeto.blade.php`, para a etiqueta verde "Certificado de registro" e para esconder "Substituir"/"Remover" do certificado de quem não tem `mudar_etapas_registro`.

- [ ] Reproduzir a prévia: linha com borda azul clara (verde quando Registrado), pílula com a fase atual, fases numa trilha vertical (✓ verde nas concluídas, anel azul na atual com o selo "ATUAL", círculo vazio nas pendentes), bloco do certificado em cartão branco e "Ver no Registro →" alinhado à direita. Antes da conclusão: borda tracejada, opacidade reduzida e "Aguardando".
- [ ] Enviar: um `label` tracejado que abre o seletor de arquivo; `wire:loading` com "Enviando certificado…"; erro em vermelho abaixo. Usar as mesmas classes de `anexos-projeto`.
- [ ] Mobile: em 360px, nome do arquivo com `truncate`, botões Baixar/Trocar quebrando para baixo (`flex-wrap`), alvos com pelo menos 40px, sem rolagem horizontal. Conferir também o tema escuro, se o projeto tiver.
- [ ] Os testes das Tasks 2 e 3 continuam passando; conferir no navegador em desktop e em 360px. Commit.
