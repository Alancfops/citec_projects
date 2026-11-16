> Tradução para leitura de `.claude/skills/session/SKILL.md`. O original em inglês é o que o Claude Code carrega — edite lá se quiser mudar o comportamento.

---
name: session
description: Use sempre que o usuário digitar /session, ou pedir para salvar, registrar, anotar ou fechar um resumo da sessão de trabalho atual. Gera um arquivo Markdown datado resumindo o que foi feito, o que ficou em aberto e os próximos passos recomendados — salvo localmente em .claude/sessions/, ignorado pelo git, nunca commitado nem enviado ao repositório do CITEC.
---

# /session — registro de resumo da sessão

Produz um registro apenas local da sessão de trabalho atual, para que o usuário (ou uma sessão futura) possa retomar o projeto sem precisar reconstruir o que aconteceu. São anotações para a pessoa, não documentação do projeto — nunca é commitado.

## Passos

1. **Pegue o horário real** — rode `date "+%Y-%m-%d %H:%M"` (ou equivalente) via Bash. Nunca chute ou estime a data/hora pelo contexto; o relógio do sistema é a fonte de verdade.
2. **Revise a conversa até aqui** nesta sessão (desde o início, não só os últimos turnos) e escreva três seções:
   - **O que foi feito** — resultados concretos: arquivos criados/editados, decisões tomadas, skills/agentes/configurações montados, commits ou pushes, qualquer coisa que o usuário confirmou ou corrigiu. Seja específico (caminhos de arquivo, valores das decisões), não vago ("mexi em coisas de frontend").
   - **O que ficou inconclusivo** — coisas começadas mas não terminadas, perguntas feitas que ainda não foram respondidas, decisões deixadas em aberto ou adiadas explicitamente, qualquer coisa sobre a qual o usuário disse "depois" / "mais tarde".
   - **Recomendações** — sua própria leitura do que deve acontecer em seguida, dado o estado atual. Concretas e acionáveis, não genéricas ("continuar o desenvolvimento").
3. **Garanta que a regra de ignore exista** — confira se o `.gitignore` tem uma entrada `.claude/sessions/` (ou equivalente). Se estiver faltando, adicione antes de escrever o arquivo, para que nem o primeiro registro de sessão corra risco de ser commitado por acidente.
4. **Escreva o arquivo** em `.claude/sessions/<YYYY-MM-DD_HHhMM>.md` (ex.: `.claude/sessions/2026-09-22_1432.md`), usando o horário do passo 1. Cada chamada de `/session` cria um arquivo novo — é um log, não um arquivo único que é sobrescrito — e cada um é autocontido (um resumo completo da sessão até aquele ponto, não só a diferença desde a última chamada), então qualquer arquivo pode ser lido sozinho.

## Modelo

```markdown
# Sessão — {DD/MM/YYYY HH:MM}

## O que foi feito
- ...

## O que ficou inconclusivo
- ...

## Recomendações
- ...
```

## Depois de escrever

Diga ao usuário o caminho do arquivo e confirme que ele está no gitignore (não presuma — diga claramente, já que o objetivo desta skill é justamente que o arquivo nunca acabe num commit). Não faça `git add` nele e não mencione o conteúdo dele em mensagens de commit ou descrições de PR.
