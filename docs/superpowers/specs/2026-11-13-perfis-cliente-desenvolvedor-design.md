# Perfis Cliente e Desenvolvedor (só o cadastro)

Desenho curto, aprovado pelo usuário em 13/11/2026.

## Por quê

O aluno desenvolvedor e a professora cliente vão acompanhar o próprio projeto direto no gerenciador, sem passar pela CITEC (ver a ideia de 13/11). A regra "vê só o projeto ligado à matrícula dele" depende de coisas que ainda não existem:

- o projeto não guarda matrícula;
- a matrícula do usuário só existe na `feat/sso-cesmac`, sem commit;
- hoje nenhum perfil bloqueia tela nenhuma.

Por isso o usuário decidiu cadastrar **só os dois perfis novos** agora.

## O que entra

- Dois perfis prontos em `PreviaAcessos::perfis()`, depois dos quatro de hoje:
  - **Desenvolvedor**: escreve observações e anexa arquivos.
  - **Cliente**: só escreve observações.
- Os dois têm um `escopo`, uma nota mostrada no cartão: "Vê só os projetos ligados a ele (em breve)."
- Os dois não podem ser editados nem duplicados. Assim ninguém dá "Ver o quadro" a um aluno antes de a regra do projeto existir.
- A tela de usuários deixa escolher esses perfis para uma conta, como os outros.

## O que fica de fora

- Matrícula no projeto e o vínculo da professora pelo usuário CESMAC.
- Esconder telas por perfil.
- O "projeto validado" da cliente, que o usuário ainda vai pensar.

Isso fica para depois do SSO.

## Abordagens

1. **Reaproveitar o `travado`** do perfil CITEC: não serve, porque na tela `travado` quer dizer "Acesso total".
2. **Chave nova `escopo` no perfil**: escolhida. Marca o perfil ligado a projetos, bloqueia a edição e a duplicação e traz a nota do cartão.

## Escolhas minhas

- **Cor**: Cliente fica com o cinza que já existe. Desenvolvedor usa um **roxo** novo (violet do Tailwind), que também entra na lista de cores dos perfis montados.
- **Branch**: `feat/perfis-cliente-desenvolvedor`, a partir da `develop`.
