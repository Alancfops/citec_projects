# Modo apresentação (TV) — design

Data: 09/11/2026 · Branch: `feat/modo-apresentacao`

## Por quê

A CITEC quer deixar o sistema rodando numa TV do setor como **vitrine** para quem é de fora (alunos,
professores, às vezes visitantes da coordenação): "olha o que a CITEC está fazendo neste semestre".
Não é painel de controle da equipe.

## Decidido com o usuário

- Um botão **"Modo apresentação"** no sistema; **só o perfil CITEC** vê e acessa.
- Clicar abre uma tela própria, sem menu/botões do sistema, que roda sozinha.
- Layout **mural** (grade de cartões, 8 por página, página troca sozinha). Os layouts "um projeto por
  vez" e "destaque + fila" foram descartados por deixarem a tela vazia.
- Cada cartão: **finalidade**, **nome**, **devs**, **professor/cliente · curso/setor**, **etapa atual**
  com a barrinha das 5 etapas. Concluídos aparecem com ✓.
- Faixa de **números do semestre** no topo: projetos, desenvolvedores, cursos/setores atendidos,
  softwares registrados no INPI.
- **Nunca aparecem:** recados, aluno solicitante, projetos "Não finalizado".
- Texto longo não pode empurrar a etapa/barra para fora do cartão (nome em até 2 linhas, devs e
  professor em 1 linha com reticências).
- Botão **"Voltar ao sistema"** que aparece ao mexer o mouse e some depois de ~3 s parado.
- Descartados: selo "INPI ✓", selo "avançou!", relógio, QR code "Fale com a CITEC" (quem pede
  sistema é só gente de dentro).
- A TV é ligada num computador perto da equipe CITEC: login normal da CITEC, sem trava extra.

## Escolhas minhas (do construtor)

- Rota `GET /quadros/{quadro}/apresentacao`, componente Livewire de página inteira, protegida por
  `can:apresentar` (Gate → `Usuario::ehCitec()`). Apresenta **o semestre aberto no quadro** (o botão
  fica no cabeçalho dele, ao lado de Exportar/Importar; só no computador).
- Tela sempre escura (independe do tema), com o azul/amarelo da marca.
- Ordem dos cartões: a padrão do quadro (nome A–Z).
- Etapa atual = a primeira etapa não concluída; todas concluídas = "Concluído".
- Troca de página a cada 10 s (era 20; usuário pediu 10 em 09/11) (Alpine, no navegador). Ao fim de cada volta, passado pelo menos 1
  minuto, a **página inteira recarrega**: pega as mudanças e mantém a sessão viva. Não usa
  `wire:poll` porque o morph do Livewire desfaz o que o Alpine esconde/mostra (achado da revisão).
- Tela cheia: botão "Tela cheia" na própria tela (o navegador só permite tela cheia após um clique);
  Esc só sai da tela cheia (padrão do navegador). Sem atalho de Esc para voltar: em modo quiosque
  levaria o sistema inteiro para a TV.
- Barra de etapas segue o estado de cada etapa (como no quadro): azul = concluída, amarelo = atual,
  cinza = pendente; projeto concluído fica todo verde.
- **Controles** (pedido em 09/11: "trocar de modo noturno e etc"): ao mexer o mouse aparecem página
  anterior/próxima, pausar/continuar, modo claro/escuro, tela cheia e voltar. Atalhos: ←/→ e
  PageUp/PageDown (passador de slides), espaço pausa. O tema da TV fica na chave
  `tema-apresentacao`, separada da do sistema, escuro por padrão; no claro o amarelo dos textos vira
  azul (contraste).
- **Tela grande** (pedido em 09/11, "pra testar"): com o navegador a partir de 2200×1100 px (monitor
  2K/4K em escala 100%), a página mostra 15 cartões (5×3) em vez de 8, com a letra proporcionalmente
  menor, para ter menos páginas. TV 4K com escala 200% conta como 1920 px e fica com 8.
- Sessão expirada: a recarga cai na tela de login, e alguém da CITEC entra de novo.
- Contagem de cursos/setores: valores distintos de `curso_setor_solicitante` ignorando caixa,
  acento e espaços; vazio não conta. Registrados no INPI: concluídos com `etapa_registro = registrado`.
- Quadro sem projetos: mensagem "Nenhum projeto neste semestre ainda".
