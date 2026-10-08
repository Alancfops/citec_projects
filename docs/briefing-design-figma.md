# Gerenciador de Projetos CITEC

Sistema interno do CITEC (CESMAC) que substitui o quadro branco dos projetos de software de cada semestre (maioria TCCs). Visual de planilha, limpo e institucional. Desktop primeiro, mas funcionando bem no celular. Sem login.

**Projeto:** Nome (obrigatório), Professor/cliente, Aluno solicitante, Dev(s), Curso/setor, Finalidade (TCC, mestrado...), Orientador. Nomes longos; campos vazios viram "—".

**Status:** Não iniciado (padrão), Em andamento, Concluído, Não finalizado. Cada um com cor própria e texto.

## Telas

1. **Quadro do semestre** (tela principal)
   - Logo, título "Projetos", seletor de semestre (ex.: 2026.2) e botão "+ Novo projeto".
   - Busca por texto e filtros de status com contador.
   - Lista em planilha: Nome · Professor/cliente · Dev(s) · Status, com colunas ordenáveis e linha clicável.
   - No celular, vira cartões empilhados.
   - Estados vazios: "Nenhum projeto neste semestre" e "Nenhum projeto encontrado".
2. **Seletor de semestre:** lista os semestres (o vigente marcado) e tem "+ Novo semestre (2027.1)" com confirmação.
3. **Painel de detalhe:** abre pela direita sobre o quadro e ocupa tela cheia no celular. Tem troca rápida de status, os campos e "Editar".
4. **Formulário novo/editar:** fica no mesmo painel, com Salvar/Cancelar e erro "não pode ficar em branco" no nome.

## Marca (obrigatório)

- Azul **#2F4F95** (primária), ciano **#00AFEF** (secundária), amarelo **#FFCC29** (só destaque) e branco.
- Cinzas livres. Vermelho só para erro.
- Contraste WCAG AA: ciano e amarelo não servem como texto sobre branco. Para texto, use #005C7E e #846500.

## Exemplos

- Inclusão digital p/ microempreendedores de Maceió · Tacy · João Lima, Rafa Torres · Em andamento
- Badges p/ alunos Odont. · Henrique · — · Não iniciado
- Identifica foto · Marketing · Bia Rocha · Concluído

## Limites

Laravel (Livewire) + Tailwind, interações simples. Sem gráficos, drag-and-drop ou exclusão de projeto. pt-BR.
