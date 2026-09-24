# Briefing de design — Gerenciador de Projetos CITEC

> **Pedido:** crie as telas (desktop e celular) de um sistema web interno. Este documento descreve **o que** o sistema precisa mostrar e fazer. O **visual** (layout, tipografia, espaçamento, componentes) fica livre, desde que respeite a identidade da marca descrita no fim.

---

## 1. O que é o sistema

O **CITEC** é o setor de Inovação e Tecnologia do **CESMAC**, uma faculdade. Todo semestre, alunos do curso de Sistemas de Informação desenvolvem projetos de software pedidos por professores, cursos e setores da instituição. A maioria desses projetos é TCC.

Hoje o setor controla esses projetos num **quadro branco físico** na parede, com o título "PROJETOS 2026." e colunas: Nome do projeto · Professores · Aluno · Devs (S.I.). O orientador de cada projeto fica numa planilha separada. Quando o semestre vira, o quadro é apagado e o histórico se perde.

O sistema substitui esse quadro. Ele deve continuar parecendo **"o quadro do setor, só que melhor"**: bater o olho e ver quais projetos existem no semestre e em que pé cada um está.

## 2. Quem usa

- **Funcionários do setor CITEC**, um grupo pequeno. É uma ferramenta interna, não é pública.
- O uso principal é no **computador**, mas a ferramenta também é usada no **celular**, por exemplo para atualizar um status rapidamente.
- **Não tem login.** O acesso é por link direto. Não desenhar tela de login, cadastro de usuário nem perfil.
- O volume é de 10 a 15 projetos por semestre hoje, mas o sistema precisa funcionar bem com **50 ou mais**.

## 3. Conceitos

- **Quadro / Semestre:** os projetos são agrupados por semestre, como "2026.1" e "2026.2". O semestre mais recente é o **vigente** e é o que abre por padrão. Semestres antigos nunca são apagados e ficam como histórico consultável (e editável).
- **Projeto:** um item do quadro, com os campos abaixo.
- **Status:** cada projeto tem um status, que pode mudar a qualquer momento para qualquer outro.

### Campos de um projeto

| Campo | Obrigatório | Exemplo |
|---|---|---|
| Nome do projeto | **sim** | "Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)" |
| Professor/cliente (quem pediu: docente ou setor) | não | "Tacy", "Marketing", "ProAG" |
| Aluno solicitante | não | "Carlos Silva" |
| Dev(s) responsável(is) (um ou mais alunos) | não | "João Lima, Rafa Torres" |
| Curso/setor solicitante | não | "Odontologia", "Medicina", "Marketing" |
| Finalidade | não | "TCC", "Mestrado", "Pós-graduação", "Uso interno" |
| Orientador | não | "Marcelo Reis" |

Os nomes de projeto podem ser **muito longos**. Muitos campos ficam **vazios**, e é comum um projeto ainda não ter dev.

### Status (4 valores fixos)

| Status | Significado |
|---|---|
| **Não iniciado** | padrão ao criar um projeto |
| **Em andamento** | desenvolvimento em curso |
| **Concluído** | finalizado com sucesso |
| **Não finalizado** | encerrado sem conclusão |

Cada status precisa ser distinguível de relance por cor ou forma, sempre com o texto junto e nunca só pela cor.

## 4. Telas e estados a desenhar

### Tela 1 — Quadro do semestre (tela principal, única página do sistema)

**Precisa conter:**

- **Cabeçalho** com a logo CESMAC/CITEC.
- **Título** "Projetos" e o **semestre atual** ("2026.2") com um seletor para trocar de semestre.
- Botão principal **"+ Novo projeto"**.
- **Busca por texto** que procura no nome do projeto, no professor/cliente e nos devs, filtrando enquanto a pessoa digita.
- **Filtro por status:** Todos · Não iniciado · Em andamento · Concluído · Não finalizado, cada um com o **contador** de projetos. Por exemplo: Todos 12 · Não iniciado 5 · Em andamento 4 · Concluído 2 · Não finalizado 1.
- **Lista de projetos em estilo planilha**, que é a referência ao quadro físico. Colunas **Nome do projeto · Professor/cliente · Dev(s) · Status**:
  - Os outros campos (aluno, curso/setor, finalidade, orientador) **não aparecem na lista**, só no detalhe.
  - Dá para **ordenar** clicando no cabeçalho de cada coluna.
  - A **linha inteira é clicável** e abre o detalhe do projeto.
  - Nomes longos quebram em no máximo 2 linhas.
  - Campo vazio aparece como "—".

**Estados:**

- Quadro com vários projetos (use os dados de exemplo da seção 6).
- **Semestre sem projetos:** mensagem "Nenhum projeto neste semestre" com o botão "+ Novo projeto".
- **Busca ou filtro sem resultado:** mensagem "Nenhum projeto encontrado" com a ação "Limpar filtros".
- **Semestre antigo aberto:** aviso discreto de que não é o vigente, com o link "Ir para o vigente".

**No celular:**

- A tabela vira uma lista de cartões ou blocos empilhados, com o nome em destaque, professor e dev menores, e o status visível.
- Os filtros de status viram uma faixa com rolagem horizontal.
- O botão "+ Novo projeto" fica fácil de alcançar.

### Tela 2 — Seletor de semestre (dropdown / menu)

- Lista os semestres do mais novo para o mais antigo, marcando o **vigente** e o **atualmente aberto**.
- No fim da lista fica a ação **"+ Novo semestre (2027.1)"**, que já sugere o próximo semestre.
- Antes de criar, aparece uma **confirmação**: "Criar quadro 2027.1? Os projetos de 2026.2 continuam no histórico."
- Depois de criar, o semestre novo abre vazio e passa a ser o vigente. Mostrar uma mensagem de sucesso: "Quadro 2027.1 criado."

### Tela 3 — Detalhe do projeto (painel lateral)

- Abre **sobre o quadro**, como um painel que desliza da direita no desktop. O quadro continua visível atrás. **No celular ocupa a tela inteira.**
- **Topo:** nome do projeto, semestre e botão de fechar.
- **Troca de status direto aqui**, sem precisar entrar em edição, porque é a ação mais frequente. Pode ser um seletor, botões segmentados ou outra solução.
- **Todos os campos** em modo leitura, nesta ordem: Curso/setor solicitante, Professor/cliente, Aluno solicitante, Dev(s) responsável(is), Finalidade, Orientador. Os vazios aparecem como "—".
- Botão **"Editar"**.

### Tela 4 — Novo projeto / Editar projeto (dentro do mesmo painel)

- Formulário com todos os campos da seção 3, em uma coluna. Só o **Nome** é obrigatório.
- Dev(s) é um único campo de texto com os nomes separados por vírgula. Mostrar uma dica embaixo: "Separe os nomes por vírgula".
- Finalidade tem a dica "Ex.: TCC, mestrado, uso interno".
- Botões **Salvar** (principal) e **Cancelar**.
- **Estado de erro:** Nome em branco mostra a mensagem "não pode ficar em branco" no próprio campo.
- No "Novo projeto", o semestre é o do quadro aberto e o status começa em "Não iniciado". Nenhum dos dois é campo do formulário.
- **Não existe excluir projeto** nesta versão.

### Mensagens de feedback (toasts ou faixas)

- **Sucesso:** "Quadro 2027.1 criado. Os semestres anteriores continuam no histórico."
- **Aviso/erro:** "O próximo semestre é 2027.2. Atualize a página e tente de novo."

## 5. Identidade visual (obrigatório)

A **paleta é oficial da marca e não pode mudar**:

| Papel | Cor | Uso |
|---|---|---|
| Primária | **Azul `#2F4F95`** | ações principais, links, títulos, estado ativo |
| Secundária | **Azul-ciano `#00AFEF`** | ações secundárias, destaques informativos, ícones |
| Destaque | **Amarelo `#FFCC29`** | só como acento: badges, pontos de atenção, detalhes. Não usar como fundo grande |
| Base | **Branco `#FFFFFF`** | fundo e superfícies |

- Cinzas neutros são livres para texto, bordas e fundos sutis. Não usar outras famílias de cor. A exceção é o **vermelho**, e só para erro de validação.
- **Acessibilidade (WCAG AA):** texto precisa de contraste de pelo menos 4.5:1.
  - O **ciano `#00AFEF` e o amarelo `#FFCC29` falham como texto sobre branco** e também como fundo de texto branco. Para texto nessas famílias, use tons mais escuros da mesma cor: ciano `#005C7E` e amarelo `#846500`.
  - O azul primário `#2F4F95` passa sem ajuste.
  - Para etiquetas de status, uma boa fórmula é fundo claro da cor com texto escuro da mesma cor.
- **Logo:** "CESMAC · CITEC". O arquivo atual é pequeno (34×32 px), então use no cabeçalho em tamanho pequeno.
- **Tom:** ferramenta de trabalho institucional, limpa e objetiva. A referência afetiva é o quadro branco com linhas azuis, uma planilha organizada. Nada de visual de "dashboard de startup" com gráficos.

## 6. Dados de exemplo (use nas telas)

**Semestre 2026.2 (vigente):**

| Nome do projeto | Professor/cliente | Dev(s) | Status |
|---|---|---|---|
| Badges p/ alunos Odont. | Henrique | — | Não iniciado |
| Desenv. de um pacote p/ visualização da distribuição anatômica de lesões por acidente em R | Marcelo Reis | Ana Souza | Em andamento |
| S/N | Audenir | — | Não iniciado |
| Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.) | Tacy | João Lima, Rafa Torres | Em andamento |
| Mapeamento inteligente de criminalidade em Maceió | Wagner | — | Não iniciado |
| Conectanutri: comunicação e nutrição em ambientes digitais baseados em evidência | Amanda Maria | Carla Mendes | Em andamento |
| Frontend acessível p/ mulheres: formação técnica com WCAG | Tacy | Rafa Torres | Concluído |
| Cosmoquinho – educação e saúde p/ todos | Ana Carolina | — | Não iniciado |
| Biomedcells 2.0 | Interno | Pedro Alves | Em andamento |
| Sist. Gestor | ProAG | — | Não finalizado |
| Identifica foto | Marketing | Bia Rocha | Concluído |
| Software p/ avaliação funcional do idoso: Sênior Teste Funcional | Erika | — | Não iniciado |

**Semestre 2026.1 (histórico):** AgilPlack · Prof. I.A. · Dea+ · Nosso Lar.

**Detalhe de exemplo** (Inclusão digital…):

| Campo | Valor |
|---|---|
| Curso/setor solicitante | Sistemas de Informação |
| Professor/cliente | Tacy |
| Aluno solicitante | Carlos Silva |
| Dev(s) | João Lima, Rafa Torres |
| Finalidade | TCC |
| Orientador | Tacy |
| Status | Em andamento |

## 7. Restrições técnicas (para o design ser implementável)

- **Implementação:** Ruby on Rails, com HTML renderizado no servidor, Hotwire (Turbo + Stimulus) e Tailwind CSS. Não há React/Vue.
- **Interações devem ser simples:**
  - Painéis que abrem e fecham.
  - Dropdowns.
  - Filtros que recarregam a lista.
  - Formulários comuns.
- **Evitar:**
  - Drag-and-drop.
  - Animações complexas.
  - Componentes que dependam de bibliotecas JS pesadas.
- **Breakpoints:** celular a partir de ~375px e desktop a partir de ~768px (tablet pode seguir o desktop).
- **Idioma:** português do Brasil.

## 8. Fora do escopo (não desenhar)

- Login, usuários, permissões.
- Excluir projeto.
- Dashboards, gráficos, relatórios.
- "Vitrine" ou loja de aplicativos com links para os apps publicados (fase futura).
- Anexos, comentários, histórico de alterações.

## 9. Entregáveis esperados

1. Quadro do semestre em desktop e celular, com os estados da seção 4.
2. Seletor de semestre aberto e a confirmação de novo semestre.
3. Painel de detalhe em desktop e celular.
4. Formulário de novo/editar, incluindo o estado de erro.
5. Componentes reutilizáveis: etiqueta de status (4 variantes), botões (primário/secundário), campo de formulário (normal/erro/dica), linha da lista, mensagens de feedback.
