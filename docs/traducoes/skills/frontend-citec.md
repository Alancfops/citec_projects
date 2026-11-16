> Tradução para leitura de `.claude/skills/frontend-citec/SKILL.md`. O original em inglês é o que o Claude Code carrega — edite lá se quiser mudar o comportamento.

---
name: frontend-citec
description: Orientações de design e implementação frontend para o gerenciador de projetos CITEC (Laravel Blade + Livewire + Alpine + Tailwind). Use sempre que construir ou alterar qualquer view Blade, layout, partial, markup de componente Livewire, trecho de Alpine ou classe CSS/Tailwind neste projeto — páginas novas, formulários, o quadro de projetos, badges de status, navegação etc. Use também antes de trabalho Figma-para-código ou de pedir code review de mudanças de frontend neste repositório. Cobre o sistema de cores tirado das telas de referência do Lovable (azul #1D4ED8 para seleção, amarelo #FACC15 para a ação principal, neutros slate, verde para concluído, Manrope), regras de responsividade mobile-first e qual plugin instalado usar em cada etapa (frontend-design para direção visual, figma para importação/handoff de design, code-review depois da implementação).
---

# Frontend — Gerenciador de Projetos CITEC

Orientações para qualquer trabalho de UI neste repositório: views/partials Blade (`resources/views`), o markup dos componentes Livewire (`resources/views/livewire`), pequenos comportamentos em Alpine.js, classes Tailwind (entrada: `resources/css/app.css`, compilado pelo Vite). É uma ferramenta interna pequena (quadro de projetos do semestre do setor CITEC da CESMAC) usada por poucos funcionários — prefira clareza e rapidez a esperteza, mas a identidade visual abaixo é uma escolha deliberada, não um placeholder, então mantenha-a consistente em todas as telas.

**Usuário principal:** o subagente `frontend-dev` (`.claude/agents/frontend-dev.md`) — uma persona de frontend sênior que carrega esta skill antes de qualquer trabalho de frontend e é responsável por aplicá-la (paleta, mobile-first e o fluxo `frontend-design`/`code-review` abaixo). Delegue tarefas de implementação de frontend a ele em vez de fazer trabalho de UI improvisado na conversa principal; se você estiver lendo esta skill diretamente, fora desse subagente, siga as mesmas regras você mesmo.

## Sistema de cores: referência do Lovable (azul, amarelo, slate, verde)

Em 08/10/2026 o usuário trocou a paleta suavizada da CESMAC pelo estilo das telas de referência no Lovable (projeto "Color Harmony Studio", `e96d8ed7-3f65-483f-afe4-8d04dd113ba4`, legível pelo MCP `lovable`: `src/routes/index.tsx` + `src/styles.css`). Esse projeto agora é a referência visual de layout, densidade e cor — consulte antes de inventar um padrão novo.

**Esta paleta está travada** — nenhuma família de cor nova sem o usuário pedir. Mover dentro da escala da mesma cor para cumprir contraste WCAG 2 (SC 1.4.3 texto ≥4.5:1, SC 1.4.11 componentes ≥3:1) já está aprovado.

Os tokens ficam em `resources/css/app.css` (`@theme`, Tailwind v4, sem arquivo de config):
- **Hexadecimais exatos ("Paleta sugerida" enviada pelo usuário, 08/10/2026)** — claro: página `#F8FAFC`, cartões/menus `#FFFFFF`, colunas das etapas `#F1F5F9`, bordas `#E2E8F0`, texto `#0F172A`, texto secundário `#475569`, azul `#1D4ED8`, amarelo `#FACC15`. Escuro: página `#111827`, cartões `#1F2937`, colunas `#182230`, bordas `#374151`, texto `#F1F5F9`, secundário `#CBD5E1`, azul `#60A5FA`, amarelo `#FACC15`. A escala `slate` está fixada nesses valores no `@theme` e no bloco `.dark`.
- **`primary`** = azul do Tailwind deslocado um passo: `DEFAULT`/`600` `#1D4ED8` (blue-700, 6.7:1 sobre branco), `700` `#1e40af`, `800` `#1e3a8a`, `50–500` = Tailwind v3 blue-50…500. Para **seleção** (filtro ativo, segmento, semestre atual: `bg-primary-100 text-primary-700` — não preenchimento sólido), links, segmento da etapa atual, anéis de foco. `bg-primary text-white` sólido só em coisas pequenas (página atual, contadores).
- **`accent`** = amarelo do Tailwind, `DEFAULT` `#FACC15`. **Só a ação principal** de cada tela (Novo projeto, Criar projeto, Salvar, Importar, Editar projeto): `.botao-acao` (`bg-accent text-slate-800`, hover `accent-500`). Nunca como cor de texto. Tons `accent-50/200` + `text-accent-800` para o selo "Transferido" e "Em revisão".
- **Neutros: `slate`** (não zinc/gray). Página `bg-slate-50`, superfícies `bg-white` puro, bordas `slate-200`, colunas do kanban `bg-slate-100`, texto secundário `slate-600`.
- **Status** (`App\Support\Cores`): Não iniciado `slate`, Em andamento `primary-50/200/700`, Concluído `emerald-50/200/700`, Não finalizado `orange`. Pontos das etapas: concluída `emerald-600`, em andamento `primary`, em revisão `accent`, pendente `slate-200`. Vermelho só para erro.
- Fonte: **Manrope** (Google Fonts, em `layouts/app`), títulos `font-extrabold`.
- **Escala: celular `html { font-size: 110% }` (usuário, 23/10/2026: o zoom de 110% ficou mais legível); computador (a partir do `md`) `99%` (usuário, 26/10/2026: o zoom de 90% em cima disso ficou mais confortável no monitor). Os breakpoints no `@theme` vêm multiplicados para acompanhar (sm/md ×1,1, lg em diante ×0,99), porque media query em rem ignora o font-size do html. Escreva tamanhos em `rem` (escala do Tailwind ou `text-[0.8125rem]`), nunca `px`: px não acompanha a base. Linhas finas, raios e sombras em px tudo bem.
- O topo mostra só "CITEC." (ponto em `text-primary`) + "Gerenciador de projetos"; o alto do menu lateral tem o selo azul com o ícone de camadas, como na referência. A logo CESMAC/CITEC (`public/logo-cesmac-citec.png`) segue como ícone da aba.

Padrões de layout da referência (já implementados — reutilize): topo branco com Exportar/Importar contornados + ícone de tema + CTA amarelo; menu lateral branco recolhível (68px ↔ 244px) com navegação, semestres e "+"; caminho → título grande → "N projetos · ● N concluídos" + período à direita; busca com o atalho "Todos os semestres →" que abre o painel de busca pela direita (`quadro/busca` + `livewire/busca-projetos`); filtros em chips quase quadrados com contagem; colunas do kanban com selo numerado quadrado, cartões compactos (finalidade, título, professor, curso, progresso de 5 segmentos, iniciais) e um "+" por etapa; janelas brancas com sobretítulo azul em caixa alta (`.sobretitulo`).

## Modo escuro

Por classe (`.dark` no `<html>`, de `localStorage['tema']` ou `prefers-color-scheme`; botão em `partials/alternar-tema`). Um bloco no fim de `resources/css/app.css` adapta tudo, então as views quase não precisam de `dark:`:
- escala `slate` invertida (página `#111827`, superfícies `#1F2937` via `.dark .bg-white`, campos `#111827`);
- tons claros (`primary-50…200`, `accent-50…200`, `emerald-50/200`, `orange`, `red`) redefinidos como versões escuras do mesmo tom;
- tons usados só como texto (`primary-700`, `emerald-700`, `accent-800`, `orange-700`) clareados **pela variável**, então variantes como `peer-checked:text-primary-700` acompanham; no escuro o próprio `primary` vira `#60A5FA`, então `bg-primary`/`.botao-primario` ganham texto escuro (`#111827`) por uma regra de classe. Não use `primary-700` como fundo (o hover do `.botao-primario` é `primary-800`).
- O CTA amarelo mantém texto escuro nos dois temas.

Ao criar UI, prefira os tokens existentes; se um texto colorido novo ficar sobre um tom claro, confira no modo escuro e estenda aquele bloco. Verifique contraste (≥4.5:1 texto) nos dois temas.

## Responsividade mobile-first

O Tailwind é mobile-first por padrão (utilitários sem prefixo = menor tela; `sm:`/`md:`/`lg:` adicionam sobrescritas para cima) — escreva toda view assim, não adapte depois:

1. Estilize primeiro para a menor viewport, sem prefixo de breakpoint. Deixe tudo plenamente utilizável no celular antes de adicionar qualquer outra coisa.
2. Adicione variantes `sm:`/`md:`/`lg:` só para *melhorar* o layout quando há mais espaço (ex.: uma lista de projetos em coluna única vira grid em `md:grid-cols-2`), nunca para consertar algo quebrado no tamanho pequeno.
3. Padrões comuns neste app: a lista do quadro de projetos deve empilhar como cards no celular e pode virar tabela/grid a partir de `md:`; formulários devem ter inputs em coluna única, largura total, no celular; a navegação deve recolher (hambúrguer ou links empilhados simples) abaixo de `md:`.
4. Teste toda view nova/alterada primeiro numa viewport com largura de celular, depois aumente — não o contrário.
5. Não há framework JS separado: a interatividade vem do Livewire (`wire:click`, `wire:model.live`, eventos) e de pequenos trechos de Alpine no markup (`x-data`, `x-on`) para gestão de foco e afins — o Alpine vem junto com o Livewire, não adicione pelo npm. Mantenha um `href` de verdade nos links que o Livewire intercepta (`wire:click.prevent`), para que funcionem em nova aba ou antes do JS carregar, e mantenha o estado na URL (`#[Url]` no componente) para que reloads e links compartilhados caiam na mesma tela.
6. Dê `wire:key` aos elementos dentro de `@foreach` e mantenha ids estáveis entre re-renders (testes e foco dependem deles, ex.: `linha-projeto-{id}`, `etapa-{id}-{estado}`).

## Fluxo de trabalho — qual plugin usar

1. **Direção visual / uma tela nova do zero** — carregue `frontend-design:frontend-design` antes de tomar decisões de layout/tipografia/uso de cor. Ela ajuda a evitar padrões com cara genérica; aplique as orientações dela dentro da paleta da marca acima (primary/secondary/accent/white), não deixe que ela introduza outra família de cor.
2. **Trabalhando a partir de um arquivo do Figma** (se o usuário compartilhar um design ou quiser que um seja criado) — use as skills `figma:*` (`figma-design-to-code` para implementar um frame do Figma como views Blade, `figma-use`/`figma-generate-design` se for enviar telas do app de volta ao Figma). Sempre carregue a skill figma específica antes de chamar a ferramenta correspondente, conforme as instruções do próprio plugin.
3. **Depois de implementar ou alterar código de frontend** — rode `code-review:code-review` no diff antes de considerar o trabalho pronto. Isso pega problemas de correção (`wire:key` faltando, actions/eventos do Livewire que não existem, N+1 introduzido por uma view nova, breakpoints `mobile-first` faltando) independentemente da etapa visual/de design acima — trate como uma etapa separada e obrigatória, não como acabamento opcional.

Não pule direto para o code-review sem a etapa de design em UI nova, e não trate a etapa de design como substituta do code-review — elas verificam coisas diferentes (estética/consistência vs. correção).
