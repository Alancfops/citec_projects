# Manual do Gerenciador de Projetos — CITEC

Tudo o que o sistema faz na primeira versão, área por área. Cada item diz **o que faz** e **como conferir**
(o resultado esperado). Use as caixas para marcar o que já foi testado.

> Para testar perfis diferentes, crie na tela **Usuários** uma conta de cada perfil (Professora de TCC, Equipe de
> design, Desenvolvedor, Cliente e um Personalizado). A conta CITEC é **uma só** e já existe. No ambiente local
> existe o botão **"Entrar como"** na tela de entrar, que entra em qualquer conta ativa sem senha. Ele só aparece
> com `APP_ENV=local`, `APP_DEBUG=true` e o sistema aberto no próprio computador; **não existe em produção**.

Atualizado em 16/12/2026.

---

## 1. Entrar no sistema

### 1.1 Conta CESMAC (SSO)
Professores, equipes, alunos e professoras clientes entram com a conta da instituição.
- [ ] **Entrar com CESMAC** leva ao SSO da CESMAC e, depois do login lá, volta já dentro do sistema.
- [ ] Conta CESMAC **sem cadastro** no sistema: volta para a tela de entrar com "Sua conta CESMAC ainda não tem
  acesso ao gerenciador. Peça à equipe CITEC."
- [ ] Conta CESMAC **desativada**: não entra.
- [ ] O botão aparece sempre. Sem o `SSO_CESMAC_CLIENT_ID` configurado, o clique volta para a tela de entrar com
  "O login com a conta CESMAC ainda não está disponível. Tente de novo mais tarde."

### 1.2 E-mail e senha (CITEC e parceiros de fora)
- [ ] E-mail e senha certos: entra.
- [ ] Senha errada: mensagem de erro, sem dizer se o e-mail existe.
- [ ] **5 senhas erradas seguidas**: o login fica bloqueado por 1 minuto.
- [ ] Mesmo trocando de rede (IP): **10 senhas erradas em 15 minutos** no mesmo e-mail bloqueiam esse e-mail, e
  **30 erros em 15 minutos** vindos do mesmo IP bloqueiam esse IP, em qualquer e-mail.
- [ ] Mostrar/esconder a senha no ícone do campo.
- [ ] O mascote da tela reage ao que é digitado (e cobre os olhos no campo de senha).

### 1.3 Primeiro acesso (senha temporária)
Toda conta de e-mail criada pela CITEC recebe por e-mail uma senha temporária.
- [ ] O e-mail chega com a senha temporária e o botão "Entrar no Gerenciador" (o link aponta para o domínio do
  sistema).
- [ ] Entrando com ela, **só abre a tela de trocar a senha**; qualquer outro endereço volta para ela.
- [ ] A senha nova precisa ter **8 ou mais caracteres, com pelo menos 4 letras (1 maiúscula e 1 minúscula) e
  4 números**, e não pode ser igual à atual. Cada regra aparece marcada conforme é cumprida.
- [ ] Senha temporária com **mais de 7 dias**: não entra mais (a CITEC precisa reenviar).

### 1.4 Esqueci a senha
- [ ] **"Esqueceu a senha?"** pede o e-mail e manda um **código** por e-mail.
- [ ] O código vale **15 minutos** e aceita **5 tentativas**; depois disso, precisa pedir outro.
- [ ] No máximo **3 códigos a cada 10 minutos** e **5 por hora** para o mesmo e-mail, mesmo trocando de rede.
- [ ] Com o código certo, a pessoa cria a senha nova (mesmas regras do 1.3) e entra.

### 1.5 Sair e conta desativada
- [ ] **Sair** (menu lateral) encerra a sessão.
- [ ] **Trocar a senha** (primeiro acesso ou "Esqueceu a senha?") desconecta a conta nos **outros** aparelhos e
  navegadores; quem trocou continua dentro.
- [ ] Se a CITEC desativar uma conta que está usando o sistema, ela é **desconectada na próxima ação**.

---

## 2. Quadro do semestre

### 2.1 Semestres
- [ ] O sistema abre no **semestre vigente** (jan–jun = `.1`, jul–dez = `.2`).
- [ ] O menu lateral lista os semestres; os anteriores ficam como histórico.
- [ ] **+ (novo semestre)** cria o próximo semestre antes da data (só quem tem "Criar e excluir semestres").
- [ ] **Excluir semestre**: só funciona se ele estiver **vazio**, **não for o vigente** e **nenhum projeto tiver
  saído dele por transferência**; nos outros casos aparece o motivo.

### 2.2 Visão em tabela
- [ ] Lista os projetos do semestre com busca, filtros, ordenação e paginação.
- [ ] **Busca** pelo nome do projeto, do professor cliente ou dos devs, ignorando maiúsculas e acentos.
- [ ] **Filtro de status** com a contagem em cada botão: Todos, Não iniciado, Em andamento, Concluído, Não
  finalizado.
- [ ] **"Concluídos sem hash"** (só CITEC): mostra os concluídos que ainda não têm hash, com a
  contagem.
- [ ] **Filtro de finalidade** (várias de uma vez): TCC, Mestrado, Doutorado, Pós-graduação, Uso interno, Outro,
  e "sem finalidade".
- [ ] **Ordenar** pelas colunas Projeto, Professor, Devs e Status (clicar de novo inverte).
- [ ] **Limpar filtros** volta tudo ao padrão.
- [ ] No celular, os filtros ficam no botão **Filtros**.

### 2.3 Visão kanban
- [ ] Uma coluna por etapa atual (Requisitos, Prototipagem, Desenvolvimento, Validação) e a coluna **Concluído**.
- [ ] Cada cartão mostra "N de 4 etapas".
- [ ] **Arrastar o cartão** para uma coluna: as etapas anteriores ficam concluídas, a de destino em andamento e as
  seguintes voltam a pendente. Arrastar para **Concluído** conclui todas.
- [ ] Se a conta **não pode mexer em alguma etapa** que o arrasto mudaria, nada muda e aparece o aviso dizendo
  quais etapas.
- [ ] Clicar no título de uma coluna expande a coluna.

### 2.4 Busca geral
- [ ] **Buscar projetos** (lupa do menu) procura em **todos os semestres** ou só no atual, com filtro de status.
- [ ] Clicar num resultado abre o projeto na janela do semestre dele.

---

## 3. Projeto

### 3.1 Criar, editar e excluir (quem tem "Criar e editar projetos")
- [ ] **Novo projeto**: nome (obrigatório), professor(a) cliente, aluno solicitante, devs, curso/setor,
  orientador, finalidade (com "Outro" pedindo o texto), observação, **Acesso CESMAC** e a **etapa em que ele
  começa** (as anteriores entram concluídas).
- [ ] Começar o projeto numa etapa adiantada exige poder mudar as etapas que isso altera; sem a permissão, o
  formulário mostra o erro embaixo da etapa e não cria.
- [ ] **Nome do app** (opcional): nome curto do app, mostrado na janela, no quadro e na busca. Não pode repetir o nome
  ou o nome do app de outro projeto do semestre. É por ele que a planilha da professora (TÍTULO = nome do app) acha o
  projeto que veio da planilha da CITEC.
- [ ] **Acesso CESMAC** (só a CITEC vê e edita; quem mais edita o projeto não vê o campo e o valor fica guardado): matrículas ou usuários CESMAC separados por vírgula, ponto e vírgula ou quebra de linha.
  É isso que faz Desenvolvedor e Cliente enxergarem o projeto.
- [ ] **Editar projeto** muda os mesmos campos.
- [ ] **Excluir projeto** (quem tem "Excluir projetos") pede confirmação e apaga o projeto com etapas, recados e
  anexos.

### 3.2 Janela do projeto
- [ ] Clicar num projeto abre a janela com **status**, **etapas**, **hash** (se concluído), **recados**, **dados**,
  **anexos** e **confirmações do cliente**.
- [ ] O endereço da janela pode ser copiado e aberto direto (abre no quadro do semestre do projeto). Projeto que a
  conta não pode ver dá **não encontrado**, igual a um projeto que não existe.
- [ ] Se a conta **perde o acesso** ao projeto (ex.: a CITEC tira a matrícula do "Acesso CESMAC") com a janela
  aberta, a próxima ação (anexar, recado, etapa...) é recusada e nada muda.

### 3.3 Etapas
Requisitos → Prototipagem → Desenvolvimento → Validação. Cada uma: Pendente, Em andamento, Em revisão ou Concluída.
- [ ] Pôr uma etapa em **Em andamento, Em revisão ou Concluída** conclui as **anteriores**.
- [ ] Pôr uma etapa em **Em andamento ou Em revisão** reabre as **seguintes** que estavam concluídas.
- [ ] **Pendente** muda só a própria etapa.
- [ ] Se a mudança alteraria uma etapa que a conta **não pode mudar**, nada muda e aparece o aviso.
- [ ] **Passar para Desenvolvimento** (Equipe de design, ou Personalizado com "Iniciar o Desenvolvimento"): com o
  Desenvolvimento **Pendente**, o seletor dele só oferece **Em andamento**, e arrastar o cartão para a coluna
  Desenvolvimento também vale (Requisitos e Prototipagem ficam concluídas). Concluir, pôr em revisão ou voltar o
  Desenvolvimento, e mexer na Validação, continua recusado. Com o Desenvolvimento já iniciado, a design só vê o estado.
- [ ] O **status** é calculado sozinho: todas pendentes = Não iniciado; todas concluídas = Concluído; o resto = Em
  andamento.
- [ ] **Concluir a Validação** (ou arrastar para Concluído) conclui o projeto. Quem tem a etapa Validação pode.
- [ ] **"Não finalizado"** é marcado à mão (quem edita projetos) e desmarcado do mesmo jeito.

### 3.4 Hash (projeto concluído, só CITEC)
- [ ] A seção **Hash** só aparece com o projeto **Concluído**; o sistema recusa gravar hash em projeto que não
  está concluído.
- [ ] **Adicionar hash** / **Editar**: texto livre, até 500 caracteres; vazio apaga.
- [ ] Reabrir o projeto esconde a seção, mas o hash fica guardado e volta quando concluir de novo.
- [ ] Só a CITEC vê e coloca o hash; a Professora de TCC e os outros perfis **não veem**.

### 3.5 Recados (observações)
- [ ] **Novo recado** (quem tem "Escrever observações"): aparece com autor, data, equipe e a etiqueta na cor do
  perfil (conta externa personalizada aparece como "Visitante").
- [ ] Mostra os 3 mais recentes; **Ver todas** mostra o resto.
- [ ] Recado **não se edita**. Quem escreveu pode **remover** o seu; a CITEC remove qualquer um.

### 3.6 Anexos (quem tem "Anexar arquivos")
- [ ] **Arquivo**: PDF, DOC, DOCX ou ODT, até **20 MB**; **ZIP** (código-fonte do projeto, ligado ao hash) até
  **30 MB**. Outro tipo ou maior: recusado com mensagem. Arquivo renomeado (ex.: texto com nome `.zip`) é recusado.
- [ ] **Link**: endereço com nome opcional.
- [ ] O arquivo pode ganhar um **apelido**; o link, um **nome**.
- [ ] **Substituir** o arquivo e **remover** anexo.
- [ ] **Baixar** o arquivo abre/baixa pelo sistema (só quem pode ver o projeto).

### 3.7 Confirmações do cliente (perfil Cliente do projeto)
- [ ] A professora cliente confirma **"Validei o protótipo"** e **"Libero para apresentação"**.
- [ ] Antes de gravar: "Você tem certeza?".
- [ ] A confirmação vira um **selo** e um **recado**.
- [ ] **"Validei o protótipo"** com o projeto ainda antes do Desenvolvimento: Requisitos e Prototipagem ficam
  **Concluídas** e o Desenvolvimento **Em andamento**; o recado diz "O projeto passou para Desenvolvimento." e o quadro
  se atualiza. Se o projeto já está em Desenvolvimento ou adiante, as etapas não mudam.
- [ ] **Só a CITEC desfaz** uma confirmação. Desfazer **não volta** as etapas.

### 3.8 Transferir de semestre (quem tem "Transferir projetos")
- [ ] **Transferir** leva o projeto (com etapas, status, recados, anexos) para outro semestre.
- [ ] O projeto mostra de qual semestre veio.

---

## 4. Planilhas

### 4.1 Importar (quem tem "Importar projetos")
- [ ] Aceita **CSV ou Excel**; escolhe o semestre de destino.
- [ ] Mostra uma **prévia** (o que entra, o que completa, o que tem erro, colunas ignoradas) antes de gravar.
- [ ] Linha que **ainda não está preenchida** (ex.: aluno sem título do projeto) não é erro: aparece em **"Ainda
  faltando dados"**, com o que falta (ex.: TÍTULO, TIPO, ORIENTADOR), e não entra. Preenchida a planilha, basta
  importar de novo.
- [ ] Linhas do mesmo projeto viram **um projeto só**.
- [ ] A coluna **Nome App** fica guardada no projeto. Uma linha cujo Projeto/TÍTULO ou Nome App é o **nome do app** de um
  projeto do semestre completa esse projeto (devs, orientador...) em vez de criar outro. Nome do app já preenchido
  não é trocado.
- [ ] Projeto que **já existe** ganha só os alunos, matrículas e **professores** que faltam, no fim da lista (sem
  diferença de maiúsculas e acentos; professor com nome abreviado, título como Prof./Dra. ou observação entre
  parênteses conta como a mesma pessoa; os que já estão não são apagados nem reordenados), e a prévia mostra só os
  que entram. Reimportar a mesma planilha não duplica nem altera nada.
- [ ] Aceita os dois modelos do setor (com a coluna **Tipo**, os **artigos** ficam de fora) e a coluna **Categoria**
  como finalidade.
- [ ] Planilha antiga com a coluna **Publicação** ou **Hash** importa sem erro (essas colunas são ignoradas).
- [ ] **Baixar modelo** (CSV ou Excel) com as colunas aceitas.
- [ ] Só a CITEC importa a coluna Matrículas; para os outros ela é ignorada.
- [ ] Linha com status ou etapas que a conta **não pode mudar** (ex.: projeto já Concluído para quem não muda a
  Validação) vira **erro na prévia** e não entra. "Não finalizado" exige "Criar e editar projetos".

### 4.2 Exportar (quem tem "Exportar projetos")
- [ ] **CSV, Excel ou PDF** do que está na tela (busca e filtros aplicados), com o aviso de quantos projetos vão
  sair antes de baixar.
- [ ] O **PDF** sai com as logos do CESMAC e da CITEC.
- [ ] As colunas **Matrículas** e **Hash** só saem para a CITEC (no CSV e no Excel).
- [ ] Com o filtro "Concluídos sem hash", exporta só esses.
- [ ] Texto que começa com `=`, `+`, `-` ou `@` sai como **texto**, nunca como fórmula: no Excel aparece igual ao
  original; no CSV ganha um `'` na frente.
- [ ] Exportar e **importar de volta** a mesma planilha no mesmo semestre não duplica projetos (nem os que começam
  com esses símbolos).

---

## 5. Publicações (só CITEC)

- [ ] **Publicações** no menu lateral lista os projetos **concluídos** de todos os semestres.
- [ ] **Filtro por semestre** e **busca pelo nome**; ordem: semestre mais recente primeiro, depois nome.
- [ ] **Editar** abre a linha: **Android**, **iOS** e **Web** com a situação (Sim, Não, Não publicável, Recusado,
  Incompatível, Suspenso, Abandonado ou sem dados, Doado, Aguardando teste ou em branco).
- [ ] **Recusado** e **Incompatível** mostram o campo **motivo** (opcional). Trocar para outra situação apaga o
  motivo.
- [ ] **Registro (INPI)**: Solicitado, **Registrado** (pede o **número**, obrigatório) ou Não registrável. Trocar
  para outra situação apaga o número.
- [ ] Cores: verde = publicado/registrado; laranja = problema (recusado, incompatível, suspenso, abandonado);
  cinza = o resto.
- [ ] Reabrir um projeto tira ele da aba; os dados ficam guardados e voltam quando concluir de novo.
- [ ] **Exportar** em **Excel** ou **PDF com as logos**, com os filtros da tela. Nas células, "Recusado (motivo)"
  e o número no lugar de "Registrado".
- [ ] Qualquer outro perfil: o link não aparece e o endereço `/publicacoes` dá **acesso negado**.
- [ ] Clicar no nome do projeto abre a janela dele no quadro.

---

## 6. Painel de dados (só CITEC)

- [ ] Gráficos: **situação dos projetos**, **projetos por área solicitante**, **por semestre**, **por finalidade**
  e **taxa de conclusão por semestre**.
- [ ] Filtro por semestre.

## 7. Modo apresentação (só CITEC)

- [ ] Mural do semestre para a TV: só leitura, com os números do semestre e os projetos em páginas.
- [ ] As páginas trocam sozinhas e a tela recarrega ao fim de cada volta (pega o que mudou).
- [ ] Botões de página anterior/próxima.

---

## 8. Usuários e permissões (só CITEC)

### 8.1 Contas
- [ ] **Nova conta**: acadêmica (matrícula ou usuário CESMAC, e-mail opcional) ou externa (e-mail, recebe a senha
  temporária).
- [ ] Nome livre; perfil escolhido entre os prontos ou **Personalizado** (permissões uma a uma).
- [ ] **Desenvolvedor** e **Cliente** só podem ser contas acadêmicas.
- [ ] **Editar** e **desativar/reativar** contas; a lista mostra o **último acesso**.
- [ ] **Excluir** conta: pede confirmação e apaga de vez. Recados e confirmações que a pessoa deixou continuam nos
  projetos com o nome dela. O "Acesso CESMAC" dos projetos não muda (se a conta for recriada com o mesmo login,
  volta a ver os mesmos projetos).
- [ ] Existe **uma única conta CITEC**, a do setor: o perfil CITEC **não aparece** como opção ao criar ou editar
  contas, e a conta CITEC não pode ser alterada, desativada nem excluída. Ninguém desativa nem exclui a própria
  conta.
- [ ] **Só a CITEC** gerencia usuários e perfis: não existe permissão para dar isso a um Personalizado.

### 8.2 Perfis (aba Perfis)
- [ ] Mostra o que cada perfil pode fazer. Criar/editar perfil aqui é **prévia** (não fica salvo).
- [ ] Marcar uma permissão marca a que ela depende; desmarcar tira as que dependem dela.

### 8.3 O que cada perfil vê e faz (conferir com uma conta de cada)

| Ação | CITEC | Professora | Design | Desenvolvedor | Cliente |
|---|---|---|---|---|---|
| Ver o quadro | todos | todos | todos | **só os seus** | **só os seus** |
| Mudar etapas | todas | todas | Requisitos e Prototipagem; **iniciar** o Desenvolvimento (Pendente → Em andamento) | — | — |
| Criar, editar e excluir projeto | ✓ | ✓ | — | — | — |
| Transferir projeto de semestre | ✓ | — | — | — | — |
| Matrículas (Acesso CESMAC) | ✓ | — | — | — | — |
| Hash e "Concluídos sem hash" | ✓ | — | — | — | — |
| Importar / exportar | ✓ | ✓ | — | — | — |
| Recados | ✓ | ✓ | ✓ | ✓ | ✓ |
| Anexos | ✓ | ✓ | ✓ | ✓ | — |
| Confirmações do cliente | desfaz | — | — | — | confirma (validar o protótipo passa para Desenvolvimento) |
| Semestres, usuários, painel, apresentação, publicações | ✓ | — | — | — | — |

- [ ] **Desenvolvedor/Cliente** "só os seus" vale em tudo: quadro, menu de semestres, contagens, busca, link direto
  para o projeto, anexos e exportação. Abrir o endereço de um projeto de fora dá **não encontrado**.
- [ ] O que a conta não pode fazer **nem aparece** na tela.

---

## 9. Interface

- [ ] Funciona no **celular** (menu lateral vira menu de cima, tabelas viram cartões) e no computador.
- [ ] **Tema claro e escuro** no botão da lua/sol; a escolha fica salva.
- [ ] Mensagens de sucesso e de erro aparecem no topo e somem sozinhas.

## 10. E-mails

- [ ] **Senha temporária** (conta nova ou reenviada) e **código de recuperação** chegam, saindo do endereço do
  domínio do sistema (Resend).
- [ ] O link dos e-mails aponta sempre para o domínio do sistema.
