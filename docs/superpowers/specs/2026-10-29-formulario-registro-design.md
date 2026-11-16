# Ler o formulário de registro de software na janela do projeto — design

Data: 29/10/2026 · Branch: `feat/ajustes-feedback` (ou uma `feat/formulario-registro` saindo de `develop`, a decidir na hora de commitar).

## Intenção

No registro de software, várias informações só o dev conhece: o que o software faz, a linguagem, o hash do código etc. O setor junta essas informações num formulário padrão do NIT, o **"Roteiro Registro de Software"** (`~/Downloads/NIT - Formulário de registro de software.docx`), e o registro é feito a partir dele. Hoje alguém teria que redigitar o formulário no sistema. A ideia é enviar o .docx preenchido dentro do projeto: o sistema lê o arquivo, mostra o que encontrou e, com a confirmação de quem enviou, guarda os dados e completa os devs do projeto.

## O formulário

É um .docx com parágrafos no formato "Rótulo: valor" e uma tabela de autores:

- Nome do Software
- Resumo do que o software faz
- Campo de Atuação do software (ver arquivo campo_de_aplicacao.pdf)
- Tipo de Programa (tipo_de_programa.pdf)
- Data da Criação
- Data da Publicação
- Linguagem de programação utilizada
- Código Hash
- Versão do código hash (vem preenchida: SHA-512)
- Autores: tabela com as colunas Nome, CPF, Qualificação, E-mail e Telefone, uma linha por autor
- Links de Apoio (links fixos do INPI, que não são lidos)

O valor pode estar no mesmo parágrafo do rótulo, depois dos dois-pontos, ou nos parágrafos seguintes, até o próximo rótulo. O resumo, por exemplo, pode ter vários parágrafos. Os rótulos são reconhecidos sem diferença de maiúsculas e acentos, e pelo começo do texto: "Campo de Atuação do software (ver …)" casa com "campo de atuação".

## Decisões do usuário

- **Só dentro do projeto.** A importação fica na janela do projeto. Criar um projeto novo a partir do formulário, direto na área de registro, ficou **fora por enquanto**: quem vai usar a área ainda não pediu.
- **CPF e telefone não são lidos nem guardados**, pelo menos por enquanto.
- **Quem é dev sai do cruzamento de nomes.** Cada autor do formulário é comparado com os devs que o projeto já tem, vindos do quadro.
- **Autor que não casa com nenhum dev entra como "autor".** Ele não vira orientador nem professor(a).

## Como funciona

1. A janela do projeto (`quadro/painel`, a mesma usada a partir do quadro e do registro) ganha uma seção **"Registro de software"**. Ela só aparece quando o projeto está no registro (`status = concluido`).
2. Na seção há o botão **"Enviar formulário (.docx)"**. Escolhido o arquivo, o sistema lê e mostra uma **prévia**, sem gravar nada:
   - os dados do software encontrados, e "não preenchido" nos que vieram vazios;
   - os autores, cada um marcado como **dev** (com a troca, quando houver: "Ana → Ana Beatriz Souza") ou como **autor**;
   - os botões "Confirmar" e "Cancelar".
3. Ao confirmar, o sistema:
   - guarda os dados do software e a lista de autores (nome, qualificação e se é dev) no projeto;
   - troca, em Dev(s), o nome curto do quadro pelo nome completo do formulário, para cada dev que casou;
   - guarda o .docx **automaticamente** como **anexo** do projeto, pelo `Anexo` que já existe, para quem quiser consultar o documento depois (pedido do usuário). Ninguém precisa anexar à parte: o arquivo aparece na lista de anexos da janela, como os outros.
4. Depois de confirmado, a seção mostra os dados guardados, só para leitura, e oferece **"Enviar outro formulário"**. Um formulário novo passa pela mesma prévia e, confirmado, **substitui** os dados anteriores e o anexo do formulário anterior (decisão do usuário: fica só o mais recente nos anexos). Para isso, o registro guarda qual anexo é o do formulário; os outros anexos do projeto não são tocados.

### Formulário corrigido × outro documento

O sistema não tenta adivinhar se o arquivo é uma versão corrigida: **o botão por onde o arquivo entra diz o que ele é**. Cada projeto tem um formulário só. Tudo o que entra por "Enviar formulário" é o formulário do projeto e, se já houver um, fica no lugar dele. Qualquer outro documento entra pelo botão de anexos que já existe, como anexo comum, e nunca substitui o formulário. Proteções contra troca por engano:

- Um arquivo sem os rótulos do roteiro recebe o erro geral descrito abaixo e não pode ser confirmado.
- Quando já existe um formulário, a prévia avisa: "Vai substituir o formulário atual (<nome do arquivo>, enviado em dd/mm/aaaa)".
- Na lista de anexos, o anexo do formulário aparece com a etiqueta "Formulário de registro".

### Cruzamento de nomes

- A comparação usa `ColunasProjeto::normalizar`, ou seja, ignora maiúsculas, acentos e espaços repetidos.
- Um dev do quadro casa com um autor quando o nome inteiro é igual ou quando **todas as palavras do nome do dev aparecem no nome do autor**. Assim, "Ana" casa com "Ana Beatriz Souza", e "Ana Souza" também.
- Se um dev casar com dois autores, ou um autor com dois devs, aquele dev fica como está e os autores entram como "autor". A prévia avisa: "não deu para saber qual autor é a Ana".
- Os devs do quadro que não casaram com ninguém continuam em Dev(s), sem mudança.

## Escolhas minhas (o usuário pode reverter)

- **O nome completo do formulário substitui o nome curto em Dev(s).** O usuário falou em "substituir ou acrescentar" e não contestou essa proposta.
- **O e-mail dos autores também não é guardado**, pelo mesmo motivo do telefone: é dado de contato pessoal. A qualificação é guardada.
- **Só .docx.** PDF fica de fora: a leitura de PDF é pouco confiável. Um .doc antigo ou um PDF recebe a mensagem "Envie o formulário em Word (.docx)".
- **As datas** são lidas como dd/mm/aaaa (também aceitam d/m/aa e "-" no lugar de "/"). Uma data que não dá para entender fica vazia, e a prévia avisa: "Data da criação: “março de 2025” não é uma data".
- **Os dados guardados não são editados à mão** nesta primeira versão. Para corrigir, a pessoa corrige o .docx e envia de novo.
- **Arquivo que não é o formulário:** quando nenhum dos rótulos é encontrado, a prévia mostra um erro geral ("Esse arquivo não parece o formulário de registro do NIT") e nada pode ser confirmado.
- **Nome do Software diferente do nome do projeto:** o nome do projeto não muda. O Nome do Software é guardado à parte e aparece na seção.

## Fica para o builder

- Onde guardar. A sugestão é uma tabela `registros_software` (1:1 com `projetos`), com os campos de texto, as duas datas e os autores em `jsonb` (`[{nome, qualificacao, dev}]`), em vez de dez colunas novas em `projetos`.
- Ler o .docx com `ZipArchive` + `DOMDocument` (o `zip` já está compilado no PHP local), sem dependência nova. Ler parágrafos (`w:p`) e tabelas (`w:tbl`) na ordem do documento.
- Limites: o mesmo máximo de tamanho dos anexos, e textos cortados num tamanho razoável (o resumo pode ser longo).
- Testes com um .docx montado no próprio teste e dados fictícios.

## Fora do escopo

- Criar um projeto a partir do formulário na área de registro.
- CPF, telefone e e-mail.
- PDF e .doc.
- Montar o pedido no INPI ou gerar documentos a partir dos dados.

## Pendências (revisão final de 29/10, para resolver depois)

**Todas resolvidas em 13/11/2026** (branch `fix/pendencias-registro`, cada uma com teste). Ficam aqui como histórico. Limite conhecido que sobrou: uma linha do resumo **sem** dois-pontos que começa pelo rótulo inteiro ("Código hash será gerado depois") ainda é lida como esse rótulo.

Problemas pequenos que a revisão final apontou. Nenhum impede o uso, e o usuário pediu para resolvê-los mais tarde:

1. **Projeto apagado entre a prévia e a confirmação.** Aparece a janela de erro 404 do Livewire, porque o projeto está travado (`#[Locked]`) no componente. Nada é gravado. Precisa de um teste e de um tratamento sem erro.
2. **Envio anterior não é apagado na hora.** Quando a pessoa escolhe outro arquivo, o envio temporário anterior fica no disco até o Livewire limpar, em 24 h.
3. **Só a extensão é conferida.** O componente checa `extensions:docx`, sem `mimes:docx` como nos outros anexos. O leitor já recusa o que não é .docx.
4. **Duas confirmações ao mesmo tempo dão erro 500.** Elas esbarram no `unique(projeto_id)`. O arquivo novo é limpo.
5. **Linha do resumo lida como rótulo.** Uma linha do resumo que começa com um rótulo ("Linguagem de programação…", "Autores…") é lida como esse rótulo.
6. **Valor sem dois-pontos se perde.** Um valor escrito depois do rótulo sem ":" é descartado. Para corrigir, tirar o prefixo reconhecido do texto em vez de procurar os dois-pontos.
7. **Células mescladas trocam as colunas.** Células mescladas (`gridSpan`/`vMerge`) na tabela de autores podem deslocar as colunas Nome e Qualificação.
