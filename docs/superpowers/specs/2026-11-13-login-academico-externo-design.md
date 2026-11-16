# Login acadêmico e login externo

Desenho aprovado pelo usuário em 13/11/2026, na branch `feat/sso-cesmac`.

## Por quê

O usuário quer manter a tela de login própria, com o Cesmaquinho, e ao mesmo tempo:
- **Login acadêmico:** quem é da CESMAC entra pelo SSO da instituição.
- **Login externo:** uma parceria da faculdade que queira ver os projetos entra com email e senha.

O SSO não aceita receber usuário e senha de outro sistema: só anuncia `authorization_code` e `refresh_token`. Por isso o login acadêmico continua indo à tela do SSO e voltando. O popup fica para depois.

## O que entra

1. **Dois tipos de conta**, escolhidos pela CITEC no cadastro.
   - **Acadêmico:** um campo só, "Usuário CESMAC ou matrícula". A pessoa clica em "Login acadêmico", o SSO confirma quem ela é e o sistema confere se a conta existe e está ativa. Não tem senha. O email é só contato e é opcional.
   - **Externo:** email de **qualquer domínio**. Recebe a senha temporária, troca a senha no primeiro acesso e tem o "esqueci a senha" com código. A conta CITEC é sempre externa.
2. **Campo unificado.** A coluna `login_cesmac` substitui `usuario_cesmac` e `matricula` e aproveita o que já estiver preenchido (migration nova; a de 10/11 já tem commit). Fica em minúsculas, sem espaços e única.
3. **PKCE: adiado (pedido do usuário, 13/11).** Enquanto ele não entra, o retorno do SSO continua recusado, porque o SSO não devolve o `state`. O desenho para depois:
   - Na ida vão o `code_challenge` e `code_challenge_method=S256`.
   - O `code_verifier` fica na sessão e vale uma vez só.
   - Na troca do `code` vai o `code_verifier`.
   - O `state` deixa de ser exigido na volta.
4. **Tela de login:** o botão vira "Login acadêmico", o formulário de email é para "parceiros e equipe CITEC", e o exemplo do email fica genérico.

## O que fica de fora

- O popup.
- Um perfil "Parceiro": a CITEC escolhe qualquer perfil para a conta externa.
- Repensar o "esqueci a senha".

## Abordagens

- **Formulário nosso mandando a senha ao SSO (grant `password`):** descartado. O SSO não oferece, e o gerenciador passaria a ver as senhas institucionais.
- **Coluna `acesso` explícita vs. tipo vindo do campo:** escolhi o tipo vindo do campo. Conta com `login_cesmac` é acadêmica; sem ele, externa. É uma regra só, sem dois dados para manter de acordo.
- **PKCE vs. esperar o `state`:** PKCE. O SSO já aceita (`S256`), e pela RFC 9700 ele protege contra login forjado e também contra `code` vazado.

## Escolhas minhas

- **Mudar de tipo** na edição segue a regra que já existia para quem entrava e saía da CITEC.
  - Acadêmico → externo: manda a senha temporária. Se o email não sai, nada é gravado.
  - Externo → acadêmico: apaga a senha.
- **Dados de exemplo:** as contas de exemplo que não são da CITEC ganham `login_cesmac`. Há uma conta externa de parceiro.
