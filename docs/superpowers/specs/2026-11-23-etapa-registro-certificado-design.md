# Etapa "Registro" na janela do projeto + certificado do INPI

Data: 23/11/2026 · Tamanho: mudança média (design curto)

## Por quê
Na janela do projeto, o cartão "Etapas" mostra só o desenvolvimento (Requisitos → Publicação). Depois que o projeto é concluído, o andamento do registro no INPI só aparece na área de Registro, e o sistema não tem onde guardar o certificado de registro. A ideia é que quem abre o projeto, inclusive o aluno e o cliente, veja nele o caminho todo até o certificado.

## Objetivos
- O cartão "Etapas" ganha uma linha **Registro** depois de Publicação. Ela mostra as fases do registro: Envio da documentação → Análise da documentação e pagamento → Confirmação INPI → Análise do INPI → Registrado.
- Na fase **Registrado**, um bloco **Certificado de registro** onde se envia o certificado (pdf/doc/docx/odt, até 20 MB) e de onde ele é baixado.
- Vale nas duas janelas, a aberta pelo Desenvolvimento e a aberta pelo Registro, porque as duas usam o mesmo `quadro/painel.blade.php` e o mesmo `EtapasProjeto`.

## Fora do escopo
- Mudar as fases pela janela do projeto. Decisão do usuário (opção A): as fases continuam sendo mudadas só na área de Registro, com a permissão `mudar_etapas_registro`. Na janela, a linha Registro só mostra o andamento.
- Exigir o certificado para marcar "Registrado".
- Enviar o certificado na API do Hub.

## O que não pode acontecer
- O aluno ou o cliente conseguir enviar, trocar ou remover o certificado.
- O contador "X de 5 concluídas" passar a contar o registro, que é um fluxo à parte.

## Abordagens
1. **Anexo marcado como certificado (escolhida pelo usuário).** O projeto ganha a coluna `certificado_anexo_id`, que aponta para um anexo (`nullOnDelete`). Reaproveita envio, download, limite e formatos de `Anexo`, e o certificado também aparece na lista de anexos. É o mesmo modelo do formulário do NIT, que fica ligado por `registro_software.anexo_id`.
2. Arquivo próprio do certificado, fora dos anexos. Duplicaria envio, download e permissão sem ganho.
3. Anexo comum sem marcação. A etapa não saberia qual arquivo é o certificado.

## Design
**Dados**
- Migration: `projetos.certificado_anexo_id` (FK para `anexos`, nullable, `nullOnDelete`).
- `Projeto::certificado()` (belongsTo Anexo).

**Linha Registro no cartão Etapas** (só leitura)
- Projeto não concluído (`status != concluido`): a linha aparece apagada, com o texto "Começa quando o projeto for concluído".
- Projeto concluído: a fase atual vem de `etapa_registro`. Se o valor for nulo, a fase atual é a primeira, mesma regra do `coalesce` da área de Registro. As fases anteriores aparecem como concluídas, a atual como em andamento e as seguintes como pendentes. A pílula da linha mostra o nome da fase atual.
- Quem tem `ver_registro` vê um link "ver no Registro", que abre o projeto na área de Registro.

**Certificado** (bloco dentro da linha, visível quando `etapa_registro = registrado` ou quando já existe certificado)
- Enviar ou trocar: só quem tem `mudar_etapas_registro` (CITEC e Equipe de registro). Mesmas validações de `Anexo`. O certificado vira um anexo do projeto, e `certificado_anexo_id` passa a apontar para ele. Trocar apaga o anexo antigo, como já acontece na substituição de anexos ("só substituir").
- Ver e baixar: qualquer pessoa que vê o projeto, pela rota `anexos.show` que já existe. O certificado não tem os dados pessoais do formulário, então não precisa da regra da LGPD.
- Na lista de anexos, o certificado aparece com uma etiqueta "Certificado de registro".
- Sem certificado: quem pode enviar vê o botão "Enviar certificado"; os outros veem "Certificado ainda não enviado".

**Decisões minhas** (o usuário pode corrigir): a linha aparece apagada antes da conclusão em vez de ficar escondida; o certificado não é exigido para marcar Registrado; se a fase voltar de Registrado, o certificado continua guardado e visível.

## Fica para quem implementar
- Se o componente `EtapasProjeto` recebe a linha Registro ou se ela vira um componente Livewire próprio, por exemplo `CertificadoRegistro`.
- Como o componente atualiza quando a fase muda na área de Registro.
- Os testes (TDD): visibilidade por perfil, quem pode enviar, troca apagando o anexo antigo, a linha antes e depois da conclusão.
