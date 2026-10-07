> Tradução para leitura de `.claude/skills/frontend-citec/SKILL.md`. O original em inglês é o que o Claude Code carrega — edite lá se quiser mudar o comportamento.

---
name: frontend-citec
description: Orientações de design e implementação frontend para o gerenciador de projetos CITEC (Laravel Blade + Livewire + Alpine + Tailwind). Use sempre que construir ou alterar qualquer view Blade, layout, partial, markup de componente Livewire, trecho de Alpine ou classe CSS/Tailwind neste projeto — páginas novas, formulários, o quadro de projetos, badges de status, navegação etc. Use também antes de trabalho Figma-para-código ou de pedir code review de mudanças de frontend neste repositório. Cobre o sistema oficial de cores da marca (azul #4A6296, azul-ciano #49AFD4, amarelo #F6D46F, quase-branco — suavizadas), regras de responsividade mobile-first e qual plugin instalado usar em cada etapa (frontend-design para direção visual, figma para importação/handoff de design, code-review depois da implementação).
---

# Frontend — Gerenciador de Projetos CITEC

Orientações para qualquer trabalho de UI neste repositório: views/partials Blade (`resources/views`), o markup dos componentes Livewire (`resources/views/livewire`), pequenos comportamentos em Alpine.js, classes Tailwind (entrada: `resources/css/app.css`, compilado pelo Vite). É uma ferramenta interna pequena (quadro de projetos do semestre do setor CITEC da CESMAC) usada por poucos funcionários — prefira clareza e rapidez a esperteza, mas a identidade visual abaixo é uma escolha deliberada, não um placeholder, então mantenha-a consistente em todas as telas.

**Usuário principal:** o subagente `frontend-dev` (`.claude/agents/frontend-dev.md`) — uma persona de frontend sênior que carrega esta skill antes de qualquer trabalho de frontend e é responsável por aplicá-la (paleta, mobile-first e o fluxo `frontend-design`/`code-review` abaixo). Delegue tarefas de implementação de frontend a ele em vez de fazer trabalho de UI improvisado na conversa principal; se você estiver lendo esta skill diretamente, fora desse subagente, siga as mesmas regras você mesmo.

## Sistema de cores: azul, azul-ciano, amarelo, branco

A paleta são quatro cores oficiais da marca, confirmadas exatamente pelo usuário (desta vez não derivadas da imagem do logo) — não introduza outros matizes (cinzas para estrutura/texto estão liberados; reserve vermelho/verde só para estados semânticos reais como erro/sucesso, se o app precisar deles depois).

**Esta paleta está travada** — nenhuma família de cor nova (padrão de biblioteca, arquivo do Figma que se desviou, "só um verde mais bonito") sem o usuário dizer explicitamente para mudar antes. Esta é a única restrição desta skill que não fica a critério de quem implementa; todo o resto do trabalho de frontend neste repositório (estrutura de componentes, layout, quais utilitários Tailwind usar) fica a cargo de quem estiver implementando.

**A única exceção permanente: conformidade de contraste WCAG 2.** Você pode — e deve — mover uma cor para outro tom *dentro da própria escala gerada* (ex.: `accent-600` → `accent-900`) quando o hex necessário para atender ao contraste WCAG 2 não é o `DEFAULT` exato da marca. Isso não é brecha para rediscutir a paleta; é trabalho de acessibilidade obrigatório, conforme o Critério de Sucesso 1.4.3 do WCAG 2.1 (Contraste Mínimo, AA): texto precisa de contraste ≥4.5:1 contra o fundo (≥3:1 para texto grande, 18pt+/14pt-negrito+), e o SC 1.4.11 (Contraste Não-textual): componentes de UI e gráficos significativos precisam de ≥3:1. Trocar para uma *família de matiz diferente* continua exigindo perguntar ao usuário antes — só o movimento dentro da escala de tint/shade da mesma cor está pré-aprovado.

- **Azul `#4A6296`** — primary. Ações principais, links, estado ativo da navegação, cabeçalhos/títulos do quadro.
- **Azul-ciano `#49AFD4`** — secondary. Um azul mais claro e enérgico para ações secundárias, estados informativos, detalhes de ícones, ou onde o `primary` ficaria pesado/escuro demais. Mantenha `primary` e `secondary` visualmente distintos na mesma tela (ex.: primary para o CTA principal, secondary para uma ação de apoio mais leve) em vez de misturá-los como se fossem intercambiáveis.
- **Amarelo `#F6D46F`** — accent. Use com moderação para destaques, badges que precisam se sobressair (ex.: uma pílula de status), detalhes de hover/foco. Amarelo como fundo grande fica ruim — use como acento, não como superfície.
- **Branco** — superfície base. No modo claro, `--color-white` vira o quase-branco `#FCFCFD` e o fundo da página (`zinc-50`) vira `#F6F7F9`, então os cartões `bg-white` ficam sobre um cinza-gelo suave, nunca branco puro. O selo da logo continua `bg-[#fff]`.

Estes são **versões suavizadas** das cores oficiais da marca (`#2F4F95`, `#00AFEF`, `#FFCC29`, confirmadas pelo usuário em 2026-09-22): em 2026-10-07 o usuário achou as originais fortes demais e escolheu "tons mais suaves" — menos saturadas, azul e ciano um pouco mais claros, amarelo pastel, mesmas famílias e mesma distribuição de cor (faixa e menu lateral azuis, CTA amarelo). Não voltar às originais nem suavizar mais sem perguntar. O logo original está salvo em `docs/logo-cesmac-citec.png`; reutilize-o diretamente no cabeçalho do site/favicon em vez de recriá-lo.

**Razões de contraste verificadas** (calculadas contra branco, usando a fórmula de luminância relativa do WCAG — não calcule no olho, os resultados são contraintuitivos):

| Token | Hex | vs. branco | Resultado WCAG |
|---|---|---|---|
| `primary` DEFAULT/600 | `#4A6296` | 6.04:1 | passa AA para texto |
| `secondary` DEFAULT/600 | `#49AFD4` | 2.51:1 | **reprova**, até para texto grande |
| `secondary-700` | `#357E99` | 4.57:1 | passa AA para texto (no limite — não sobre fundos tingidos) |
| `secondary-800` | `#265B6E` | 7.49:1 | passa AA para texto |
| `accent` DEFAULT/600 | `#F6D46F` | 1.44:1 | **reprova feio** |
| `accent-700` | `#B19950` | 2.78:1 | **reprova**, até para texto grande |
| `accent-800` | `#806E3A` | 4.99:1 | passa AA para texto |
| `accent-900` | `#544826` | 9.01:1 | passa AA para texto |

Regras práticas que decorrem disso:
- **`primary` é seguro como está** para botões sólidos com texto branco ou como texto corrido sobre branco — nenhum ajuste necessário.
- **`secondary` DEFAULT/600 reprova no contraste de cara.** Nunca use como texto corrido sobre branco, nem como fundo de botão sólido com texto branco por cima — use `secondary-800` para isso (`bg-secondary-800 text-white`). Reserve `secondary` DEFAULT/600 para elementos decorativos grandes, ícones ou bordas onde nenhum texto fique diretamente sobre/dentro dele.
- **`accent` DEFAULT/600 é só decorativo** — nunca como cor de texto, nunca como fundo sólido com texto branco. Use como pequeno destaque (borda, ponto, ícone) ou faixa fina de fundo, não como superfície sobre a qual fica texto.
- **Padrão de pílula de status / badge** (fundo claro + texto mais escuro da mesma família): use `bg-{cor}-100 text-{cor}-800` ou `-900`, não `-700` — ex.: `bg-accent-100 text-accent-800` (4.75:1, passa) em vez de `text-accent-700` (2.65:1, reprova); `bg-secondary-100 text-secondary-800` (6.71:1) em vez de `-700` (4.10:1, só texto grande). `primary-700` sobre `primary-100` já passa com folga (7.73:1) e não precisa de ajuste.

Defina-as como tokens de tema do Tailwind em vez de colocar hex fixo nas views, para que a paleta seja uma única fonte de verdade:

Elas já estão em `resources/css/app.css` como variáveis `@theme` do Tailwind v4 (configuração em CSS, sem `tailwind.config.js`):

```css
@theme {
  --color-primary: #4A6296;   /* azul da marca, suavizado */
  --color-primary-50: #F4F6F9; /* ... 100–900: #E7EBF1 #D0D6E4 #AEB8D0 #8091B5 #6075A3 #4A6296 #35476C #26334E #192133 */
  --color-secondary: #49AFD4; /* azul-ciano da marca, suavizado */
  --color-secondary-50: #F4FAFC; /* ... 100–900: #E7F5F9 #D0EAF4 #ADDBEC #80C7E1 #5FB9D9 #49AFD4 #357E99 #265B6E #193B48 */
  --color-accent: #F6D46F;    /* amarelo da marca, suavizado (pastel) */
  --color-accent-50: #FEFCF6; /* ... 100–900: #FEF9EC #FDF4DA #FBECBE #F9E19A #F7D980 #F6D46F #B19950 #806E3A #544826 */
}
```

`primary`, `secondary` e `accent` (`600`/`DEFAULT`) são as cores da marca suavizadas; os demais tons são uma escala gerada (50–500 misturados com branco, 700–900 com preto) para estados de hover, fundos sutis e bordas. `white` vira `#FCFCFD` no modo claro (pela variável, não sobrescrevendo `.bg-white`, para estados como `peer-checked:bg-primary` continuarem valendo). Use os nomes semânticos nas views (`bg-primary text-white`, `bg-secondary-100 text-secondary-800`, `bg-accent-100 text-accent-800` para uma pílula de status — veja a tabela de contraste acima para entender por que `-800` e não `-700`) — não `blue-600`/`yellow-400` crus da paleta padrão do Tailwind, que não batem com a marca.

**As cores de status são a única exceção aprovada à paleta travada** (confirmado pelo usuário em 2026-09-28): funcionam como luzes indicadoras (tipo semáforo), não como cores da marca, então seguem as telas base do Figma (`docs/figma/`). Padrão de pílula `bg-*-50 border-*-{100|200} text-*-{600|700|800}`, definido num lugar só, em `App\Support\Cores::STATUS` (estados das etapas em `Cores::ESTADO`/`PONTO`/`MARCADOR`):

| Status | Classes | Contraste do texto |
|---|---|---|
| Não iniciado | `bg-zinc-100 border-zinc-200 text-zinc-600` | 7.03:1 |
| Em andamento | `bg-secondary-50 border-secondary-200 text-secondary-800` | 6.88:1 |
| Concluído | `bg-green-50 border-green-200 text-green-700` | 4.79:1 |
| Não finalizado | `bg-orange-50 border-orange-100 text-orange-700` | 4.88:1 |

Verde/laranja ficam reservados para status (e vermelho para erros) — não espalhe essas cores para botões, links ou cabeçalhos. Os cinzas neutros do Figma são o `zinc` do Tailwind.

## Modo escuro (adicionado em 2026-10-06)

Existe um modo escuro por classe (`.dark` no `<html>`, aplicado antes do CSS a partir da escolha salva em `localStorage['tema']` ou, sem ela, de `prefers-color-scheme`; botão em `partials/alternar-tema`). **As cores da marca não mudam no escuro**: a faixa do topo e os botões principais continuam `#4A6296`, os destaques continuam `#F6D46F` com texto `accent-900`. O que se adapta fica num bloco só, no fim de `resources/css/app.css`:
- as variáveis neutras `zinc`/`gray` são invertidas, e os tons claros (`*-50`…`*-200`) de primary/secondary/accent/green/orange/red viram versões escuras do mesmo tom — as classes existentes acompanham sozinhas, sem `dark:` em tudo;
- superfícies `bg-white` (e `.campo`, `.botao-secundario`) viram a superfície escura `#1c1f26`; `text-white` não muda;
- textos coloridos usados sobre tons claros (`text-primary`, `text-primary-700`, `text-secondary-800`, `text-accent-800`, `text-green-700`, `text-orange-700`, `text-red-600/700`) ganham um tom mais claro da mesma família; `text-primary-100` mantém o tom original (fica sobre a faixa azul).

Ao criar tela nova: use os tokens existentes; se uma classe de cor nova ficar sobre um tom claro, confira também no escuro e acrescente a versão clara dela nesse bloco. O que precisa ficar branco nos dois temas (ex.: o selo da logo) usa `bg-[#fff]`, não `bg-white`. Confira o contraste (≥4,5:1 em texto) nos dois temas — a exceção de WCAG da paleta vale igual no escuro.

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
