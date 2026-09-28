# Telas do MVP com dados mockados — Plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** colocar no ar, no localhost, todas as telas do MVP (quadro em estilo planilha, painel de detalhe, cadastro e edição, troca de status, seletor e virada de semestre) funcionando sobre dados em memória.

**Architecture:**
- É um app Rails 8.1 gerado sem Active Record.
- `Quadro` e `Projeto` são classes ActiveModel com a mesma interface pública que os models Active Record terão na fase 2. Elas guardam os dados em `DadosMock`, um store em memória protegido por Mutex, com semente vinda do quadro físico.
- A tela única é o quadro. Ela tem um Turbo Frame `tabela`, onde ficam busca, filtro e ordenação, e um Turbo Frame `painel`, onde ficam detalhe e formulário. As atualizações usam Turbo Streams.

**Tech Stack:** Ruby 3.3.0, Rails 8.1.3.1, tailwindcss-rails 4.6 (Tailwind v4, com tema via `@theme` em CSS), turbo-rails 2.0, stimulus-rails 1.3, importmap. Testes em Minitest.

**Spec:** `docs/superpowers/specs/2026-09-24-telas-mvp-design.md`

## Global Constraints

- Sem Docker, sem Node build e sem Active Record nesta fase (`rails new --skip-active-record`).
- A paleta é travada: `primary #2F4F95`, `secondary #00AFEF`, `accent #FFCC29` e branco. O vermelho só pode aparecer em erro de validação.
- **Contraste:** nunca usar `secondary`/`accent` DEFAULT como cor de texto. As pílulas usam `-100` no fundo e `-800` no texto (em `primary`, `-700`).
- **Mobile-first:** o estilo sem prefixo é o do celular, e `md:` amplia.
- A tabela tem as colunas **Nome do projeto · Professor/cliente · Dev(s) · Status**. Não há sigla de curso nem coluna de aluno.
- **Rótulos de status:** "Não iniciado", "Em andamento", "Concluído", "Não finalizado". Novo projeto começa com `nao_iniciado`.
- A interface pública dos models mock é: `Quadro.find/vigente/vigente!/recentes_primeiro/proximo_semestre_sugerido/create`, `Quadro#projetos/contagens_por_status/proximo_semestre/vigente?`, `Projeto.find/filtrar`, `Projeto#save/update/quadro/devs_texto/rotulo_status/persisted?`. Controllers e views usam **só** essa interface.
- As tarefas rodam pelo Makefile: `make` (instala dependências), `make start` (sobe o sistema), `make test`.
- As mensagens de commit são em português e terminam com `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Busca com `%`, `_` ou acentos** ("inclusao" deve achar "Inclusão"). Não pode quebrar e precisa encontrar o texto literal. O teste fica na Task 2.
2. **`sort`/`dir` arbitrários na URL** (`?sort=;drop&dir=xyz`). O esperado é voltar para ordenação por nome crescente, sem erro. Os testes ficam nas Tasks 2 e 4.
3. **PATCH com status inválido** (`status=invalido`). Deve responder 422 sem alterar o registro, e nunca 500. O teste fica na Task 7.
4. **Abrir `/projetos/:id` direto (F5 com o painel aberto).** Tem que renderizar a página inteira do quadro com o painel já preenchido. O teste fica na Task 6.
5. **Duplo clique em "+ Novo semestre".** O segundo POST não pode criar um semestre a mais. Ele deve ser recusado com aviso. O teste fica na Task 5.

---

### Task 1: Scaffold do app Rails, Makefile e tema Tailwind

**Files:**
- Create: todo o esqueleto gerado pelo `rails new`, em `app/`, `config/`, `bin/`, `test/` e demais pastas
- Create: `Makefile`
- Modify: `.gitignore`, para acrescentar as entradas do Rails
- Modify: `config/application.rb`, para ajustar time zone, locale e a resposta 404 do mock
- Create: `app/models/registro_nao_encontrado.rb`
- Modify: `app/assets/tailwind/application.css`, que recebe os tokens da marca
- Create: `app/assets/images/logo-cesmac-citec.png`, copiado de `docs/`

**Interfaces:**
- Produces: a classe de erro `RegistroNaoEncontrado`, que o Rails mapeia para 404. Também produz os tokens Tailwind `primary-*`, `secondary-*` e `accent-*` e as classes `.botao-primario` e `.botao-secundario`.

- [ ] **Step 1: Gerar o app na pasta atual, preservando README/.gitignore/CLAUDE.md**

```bash
cd /home/alan/myProjects/citec_projetos
rails new . --skip --skip-git --skip-active-record --skip-docker --skip-kamal \
  --skip-thruster --skip-solid --skip-action-mailer --skip-action-mailbox \
  --skip-action-text --skip-active-storage --skip-action-cable --skip-jbuilder \
  --skip-system-test --skip-ci -c tailwind
```

O esperado é o bundle install terminar sem erro. Os arquivos `README.md` e `.gitignore` aparecem como "skip".

- [ ] **Step 2: Acrescentar as entradas do Rails ao `.gitignore`**

Acrescente no final do `.gitignore`, trocando o comentário "Will be replaced/extended once `rails new`…" por:

```gitignore
# Rails
/.bundle
/log/*
/tmp/*
!/log/.keep
!/tmp/.keep
/tmp/pids/*
!/tmp/pids/.keep
/storage/*
!/storage/.keep
/public/assets
/app/assets/builds/*
!/app/assets/builds/.keep
/config/master.key
/.env*
```

- [ ] **Step 3: Makefile** (as indentações são TAB)

```makefile
.PHONY: setup dev test lint

setup:
	bundle install

dev:
	bin/dev

test:
	bin/rails test

lint:
	bin/rubocop
```

- [ ] **Step 4: Configurar a aplicação**

Em `config/application.rb`, dentro de `class Application`, logo abaixo de `config.load_defaults 8.1`, acrescente:

```ruby
    config.time_zone = "America/Maceio"
    # Enquanto os models são mock (sem Active Record), "não encontrado" vira 404.
    config.action_dispatch.rescue_responses["RegistroNaoEncontrado"] = :not_found
```

Crie `app/models/registro_nao_encontrado.rb`:

```ruby
class RegistroNaoEncontrado < StandardError; end
```

- [ ] **Step 5: Tokens da marca no Tailwind v4**

Substitua o conteúdo de `app/assets/tailwind/application.css` por:

```css
@import "tailwindcss";

@theme {
  --color-primary: #2F4F95;
  --color-primary-50: #EEF2FA;
  --color-primary-100: #DAE3F5;
  --color-primary-200: #B6C7EB;
  --color-primary-300: #86A2DE;
  --color-primary-400: #567DD0;
  --color-primary-500: #325CB8;
  --color-primary-600: #2A4D99;
  --color-primary-700: #1C3569;
  --color-primary-800: #112041;
  --color-primary-900: #070C19;

  --color-secondary: #00AFEF;
  --color-secondary-50: #EAF9FF;
  --color-secondary-100: #D1F2FF;
  --color-secondary-200: #A3E6FE;
  --color-secondary-300: #65D6FF;
  --color-secondary-400: #28C5FF;
  --color-secondary-500: #00ABEA;
  --color-secondary-600: #00AEEF;
  --color-secondary-700: #0082B1;
  --color-secondary-800: #005C7E;
  --color-secondary-900: #00374B;

  --color-accent: #FFCC29;
  --color-accent-50: #FFFAEA;
  --color-accent-100: #FFF4D1;
  --color-accent-200: #FEE9A3;
  --color-accent-300: #FFDA65;
  --color-accent-400: #FFCB28;
  --color-accent-500: #EAB200;
  --color-accent-600: #FFCC29;
  --color-accent-700: #B78B00;
  --color-accent-800: #846500;
  --color-accent-900: #5C4700;
}

@layer components {
  .botao-primario {
    @apply inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary;
  }

  .botao-secundario {
    @apply inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary;
  }
}
```

- [ ] **Step 6: Copiar a logo**

```bash
cp docs/logo-cesmac-citec.png app/assets/images/logo-cesmac-citec.png
```

- [ ] **Step 7: Verificar**

```bash
make test
bin/rails tailwindcss:build
```

O esperado é "0 runs, 0 assertions, 0 failures" e o build do Tailwind terminar sem erro.

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "Scaffold Rails 8.1 sem Active Record, Makefile e tema Tailwind da marca

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: Models mock (`DadosMock`, `Quadro`, `Projeto`)

**Files:**
- Create: `app/models/dados_mock.rb`, `app/models/quadro.rb`, `app/models/projeto.rb`
- Modify: `test/test_helper.rb`
- Test: `test/models/quadro_test.rb`, `test/models/projeto_test.rb`

**Interfaces:**
- Consumes: `RegistroNaoEncontrado` (Task 1)
- Produces:
  - `DadosMock.quadros` → `Array<Quadro>` (cópias)
  - `DadosMock.projetos` → `Array<Projeto>` (cópias)
  - `DadosMock.salvar_quadro(q)` e `DadosMock.salvar_projeto(p)`, que atribuem `id` quando o registro é novo
  - `DadosMock.resetar!`, que volta para a semente
  - `DadosMock.limpar!`, que deixa o store vazio
  - `Quadro.find(id)`, `.recentes_primeiro`, `.vigente`, `.vigente!`, `.semestre_para(data)`, `.proximo_semestre_sugerido`, `.create(semestre:)`
  - `Quadro#projetos` → `Array<Projeto>`, `#contagens_por_status` → `Hash{"nao_iniciado"=>Integer,...}`, `#proximo_semestre`, `#vigente?`, `#to_s`
  - `Projeto::STATUS`, `Projeto::ROTULOS_STATUS`, `Projeto::COLUNAS_ORDENAVEIS` (`%w[nome professor devs status]`)
  - `Projeto.find(id)`, `.filtrar(projetos, q:, status:, sort:, dir:)`, `.rotulo_status(s)`
  - `Projeto#save`, `#update(attrs)`, `#quadro`, `#devs_texto`, `#devs_texto=`, `#rotulo_status`, `#persisted?`

- [ ] **Step 1: test_helper reseta o mock a cada teste**

Substitua `test/test_helper.rb` por:

```ruby
ENV["RAILS_ENV"] ||= "test"
require_relative "../config/environment"
require "rails/test_help"

module ActiveSupport
  class TestCase
    parallelize(workers: :number_of_processors)

    setup { DadosMock.resetar! }

    def projeto_chamado(nome)
      Projeto.all.find { |projeto| projeto.nome == nome } || raise("projeto #{nome.inspect} não está na semente")
    end

    def quadro_do_semestre(semestre)
      Quadro.all.find { |quadro| quadro.semestre == semestre } || raise("quadro #{semestre} não está na semente")
    end
  end
end
```

- [ ] **Step 2: Escrever os testes que falham para `Quadro`**

Crie `test/models/quadro_test.rb`:

```ruby
require "test_helper"

class QuadroTest < ActiveSupport::TestCase
  test "aceita semestre AAAA.1 e AAAA.2" do
    assert Quadro.new(semestre: "2027.1").valid?
    assert Quadro.new(semestre: "2027.2").valid?
  end

  test "rejeita formatos inválidos" do
    ["2027", "2027.3", "27.1", "2027-1", "", nil].each do |semestre|
      assert_not Quadro.new(semestre: semestre).valid?, "deveria rejeitar #{semestre.inspect}"
    end
  end

  test "semestre é único" do
    quadro = Quadro.new(semestre: "2026.2")
    assert_not quadro.valid?
    assert_includes quadro.errors[:semestre], "já existe"
  end

  test "recentes_primeiro ordena do mais novo para o mais antigo" do
    assert_equal %w[2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
  end

  test "vigente é o quadro mais recente" do
    assert_equal "2026.2", Quadro.vigente.semestre
    assert Quadro.vigente.vigente?
    assert_not quadro_do_semestre("2026.1").vigente?
  end

  test "vigente! cria o quadro do semestre da data atual quando não há nenhum" do
    DadosMock.limpar!
    travel_to Date.new(2026, 9, 24) do
      quadro = Quadro.vigente!
      assert quadro.persisted?
      assert_equal "2026.2", quadro.semestre
    end
  end

  test "semestre_para usa .1 para jan-jun e .2 para jul-dez" do
    assert_equal "2026.1", Quadro.semestre_para(Date.new(2026, 6, 30))
    assert_equal "2026.2", Quadro.semestre_para(Date.new(2026, 7, 1))
  end

  test "proximo_semestre vira o ano no .2" do
    assert_equal "2026.2", Quadro.new(semestre: "2026.1").proximo_semestre
    assert_equal "2027.1", Quadro.new(semestre: "2026.2").proximo_semestre
  end

  test "proximo_semestre_sugerido segue o vigente" do
    assert_equal "2027.1", Quadro.proximo_semestre_sugerido
  end

  test "create persiste e atribui id" do
    quadro = Quadro.create(semestre: "2027.1")
    assert quadro.persisted?
    assert_equal quadro, Quadro.find(quadro.id)
  end

  test "find levanta RegistroNaoEncontrado para id inexistente" do
    assert_raises(RegistroNaoEncontrado) { Quadro.find(999) }
  end

  test "projetos traz só os projetos do quadro" do
    nomes = quadro_do_semestre("2026.1").projetos.map(&:nome)
    assert_includes nomes, "AgilPlack"
    assert_not_includes nomes, "Identifica foto"
  end

  test "contagens_por_status inclui todos os status, mesmo zerados" do
    contagens = quadro_do_semestre("2026.2").contagens_por_status
    assert_equal Projeto::STATUS, contagens.keys
    assert_equal quadro_do_semestre("2026.2").projetos.size, contagens.values.sum
  end
end
```

- [ ] **Step 3: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `NameError: uninitialized constant DadosMock`.

- [ ] **Step 4: Escrever os testes que falham para `Projeto`**

Crie `test/models/projeto_test.rb`:

```ruby
require "test_helper"

class ProjetoTest < ActiveSupport::TestCase
  setup { @quadro = quadro_do_semestre("2026.2") }

  test "nome é obrigatório" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "  ")
    assert_not projeto.save
    assert_includes projeto.errors[:nome], "não pode ficar em branco"
  end

  test "novo projeto começa como não iniciado" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "Novo")
    assert projeto.save
    assert_equal "nao_iniciado", Projeto.find(projeto.id).status
  end

  test "status inválido não salva e não altera o store" do
    projeto = projeto_chamado("Identifica foto")
    assert_not projeto.update(status: "invalido")
    assert_equal "concluido", Projeto.find(projeto.id).status
  end

  test "devs_texto separa por vírgula e ignora vazios" do
    projeto = Projeto.new(devs_texto: " Ana , ,João,  ")
    assert_equal %w[Ana João], projeto.devs_responsaveis
    assert_equal "Ana, João", projeto.devs_texto
    assert_equal [], Projeto.new(devs_texto: "").devs_responsaveis
  end

  test "save transforma texto em branco em nil" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: " X ", orientador: "   ")
    projeto.save
    assert_equal "X", projeto.nome
    assert_nil projeto.orientador
  end

  test "update persiste alterações" do
    projeto = projeto_chamado("Sist. Gestor")
    assert projeto.update(status: "em_andamento", devs_texto: "Bia")
    salvo = Projeto.find(projeto.id)
    assert_equal "em_andamento", salvo.status
    assert_equal ["Bia"], salvo.devs_responsaveis
  end

  test "rotulo_status em português" do
    assert_equal "Não finalizado", Projeto.new(status: "nao_finalizado").rotulo_status
  end

  test "filtrar por status" do
    resultado = Projeto.filtrar(@quadro.projetos, status: "concluido")
    assert resultado.any?
    assert resultado.all?(&:concluido?)
  end

  test "status desconhecido no filtro é ignorado" do
    assert_equal @quadro.projetos.size, Projeto.filtrar(@quadro.projetos, status: "xyz").size
  end

  test "busca ignora caixa e acento em nome, professor e devs" do
    assert_includes Projeto.filtrar(@quadro.projetos, q: "inclusao").map(&:nome).join, "Inclusão digital"
    assert_includes Projeto.filtrar(@quadro.projetos, q: "WAGNER").map(&:professor_cliente), "Wagner"
    assert_includes Projeto.filtrar(@quadro.projetos, q: "bia").map(&:nome), "Identifica foto"
  end

  test "busca por % e _ é literal" do
    assert_empty Projeto.filtrar(@quadro.projetos, q: "%")
    assert_empty Projeto.filtrar(@quadro.projetos, q: "_")
  end

  test "ordena por nome ascendente por padrão, inclusive com coluna inválida" do
    nomes = Projeto.filtrar(@quadro.projetos, sort: ";drop", dir: "xyz").map(&:nome)
    assert_equal nomes.sort_by { |n| Projeto.normalizar(n) }, nomes
  end

  test "ordena por status desc e deixa vazios no fim ao ordenar por devs" do
    status = Projeto.filtrar(@quadro.projetos, sort: "status", dir: "desc").map(&:status)
    assert_equal status.sort_by { |s| -Projeto::STATUS.index(s) }, status

    devs = Projeto.filtrar(@quadro.projetos, sort: "devs", dir: "desc").map(&:devs_texto)
    primeiro_vazio = devs.index("")
    assert devs[primeiro_vazio..].all?(&:empty?), "vazios devem ficar no fim"
  end
end
```

- [ ] **Step 5: Implementar `DadosMock`**

Crie `app/models/dados_mock.rb`:

```ruby
# Store em memória usado enquanto não há banco (fase 1). Some ao reiniciar o servidor.
# Na fase 2, Quadro e Projeto viram Active Record e este arquivo é removido.
module DadosMock
  TRAVA = Mutex.new

  SEMENTE_QUADROS = [
    { id: 1, semestre: "2026.1" },
    { id: 2, semestre: "2026.2" }
  ].freeze

  SEMENTE_PROJETOS = [
    { quadro_id: 1, nome: "AgilPlack", curso_setor_solicitante: "MPPS", finalidade: "Mestrado", status: "concluido", devs_responsaveis: ["Lucas Pereira"] },
    { quadro_id: 1, nome: "Prof. I.A.", curso_setor_solicitante: "Interno", finalidade: "Uso interno", status: "concluido" },
    { quadro_id: 1, nome: "Dea+", status: "nao_finalizado" },
    { quadro_id: 1, nome: "Nosso Lar", curso_setor_solicitante: "Externo", status: "concluido", devs_responsaveis: ["Marina Costa"] },
    { quadro_id: 2, nome: "Badges p/ alunos Odont.", professor_cliente: "Henrique", curso_setor_solicitante: "Odontologia", finalidade: "TCC" },
    { quadro_id: 2, nome: "Desenv. de um pacote p/ visualização da distribuição anatômica de lesões por acidente em R", professor_cliente: "Marcelo Reis", curso_setor_solicitante: "Odontologia", finalidade: "Pós-graduação", orientador: "Marcelo Reis", status: "em_andamento", devs_responsaveis: ["Ana Souza"] },
    { quadro_id: 2, nome: "S/N", professor_cliente: "Audenir", curso_setor_solicitante: "Medicina" },
    { quadro_id: 2, nome: "Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)", professor_cliente: "Tacy", aluno_solicitante: "Carlos Silva", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC", orientador: "Tacy", status: "em_andamento", devs_responsaveis: ["João Lima", "Rafa Torres"] },
    { quadro_id: 2, nome: "Mapeamento inteligente de criminalidade em Maceió", professor_cliente: "Wagner", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC" },
    { quadro_id: 2, nome: "Conectanutri: comunicação e nutrição em ambientes digitais baseados em evidência", professor_cliente: "Amanda Maria", curso_setor_solicitante: "Nutrição", finalidade: "TCC", status: "em_andamento", devs_responsaveis: ["Carla Mendes"] },
    { quadro_id: 2, nome: "Frontend acessível p/ mulheres: formação técnica com WCAG", professor_cliente: "Tacy", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC", status: "concluido", devs_responsaveis: ["Rafa Torres"] },
    { quadro_id: 2, nome: "Cosmoquinho – educação e saúde p/ todos", professor_cliente: "Ana Carolina", curso_setor_solicitante: "Medicina" },
    { quadro_id: 2, nome: "Biomedcells 2.0", professor_cliente: "Interno", curso_setor_solicitante: "Biomedicina", finalidade: "Uso interno", status: "em_andamento", devs_responsaveis: ["Pedro Alves"] },
    { quadro_id: 2, nome: "Sist. Gestor", professor_cliente: "ProAG", curso_setor_solicitante: "ProAG", finalidade: "Uso interno", status: "nao_finalizado" },
    { quadro_id: 2, nome: "Identifica foto", professor_cliente: "Marketing", curso_setor_solicitante: "Marketing", finalidade: "Uso interno", status: "concluido", devs_responsaveis: ["Bia Rocha"] },
    { quadro_id: 2, nome: "Software p/ avaliação funcional do idoso: Sênior Teste Funcional", professor_cliente: "Erika", curso_setor_solicitante: "Fisioterapia", finalidade: "TCC" }
  ].freeze

  class << self
    def quadros = TRAVA.synchronize { dados[:quadros].map(&:dup) }
    def projetos = TRAVA.synchronize { dados[:projetos].map(&:dup) }

    def salvar_quadro(quadro) = salvar(:quadros, quadro)
    def salvar_projeto(projeto) = salvar(:projetos, projeto)

    def resetar!
      TRAVA.synchronize do
        @dados = {
          quadros: SEMENTE_QUADROS.map { |atributos| Quadro.new(atributos) },
          projetos: SEMENTE_PROJETOS.each_with_index.map { |atributos, i| Projeto.new(atributos.merge(id: i + 1)) }
        }
      end
    end

    def limpar!
      TRAVA.synchronize { @dados = { quadros: [], projetos: [] } }
    end

    private

    def dados = @dados

    def salvar(colecao, registro)
      TRAVA.synchronize do
        lista = dados[colecao]
        registro.id ||= (lista.map(&:id).max || 0) + 1
        lista.reject! { |existente| existente.id == registro.id }
        lista << registro.dup
      end
    end
  end

  resetar!
end
```

- [ ] **Step 6: Implementar `Quadro`**

Crie `app/models/quadro.rb`:

```ruby
# Fase 1: model em memória (ActiveModel). Na fase 2 vira ApplicationRecord com a mesma interface.
class Quadro
  include ActiveModel::Model
  include ActiveModel::Attributes

  FORMATO_SEMESTRE = /\A\d{4}\.[12]\z/

  attribute :id, :integer
  attribute :semestre, :string

  validates :semestre, format: { with: FORMATO_SEMESTRE, message: "deve estar no formato AAAA.1 ou AAAA.2" }
  validate :semestre_unico

  class << self
    def all = DadosMock.quadros

    def find(id)
      all.find { |quadro| quadro.id == id.to_i } || raise(RegistroNaoEncontrado, "Quadro #{id} não encontrado")
    end

    def recentes_primeiro = all.sort_by(&:semestre).reverse
    def vigente = recentes_primeiro.first
    def vigente! = vigente || create(semestre: semestre_para(Date.current))
    def semestre_para(data) = "#{data.year}.#{data.month <= 6 ? 1 : 2}"
    def proximo_semestre_sugerido = vigente&.proximo_semestre || semestre_para(Date.current)

    def create(atributos)
      new(atributos).tap(&:save)
    end
  end

  def save
    return false unless valid?

    DadosMock.salvar_quadro(self)
    true
  end

  def persisted? = id.present?
  def projetos = Projeto.all.select { |projeto| projeto.quadro_id == id }

  def contagens_por_status
    contagens = projetos.map(&:status).tally
    Projeto::STATUS.index_with { |status| contagens.fetch(status, 0) }
  end

  def proximo_semestre
    ano, periodo = semestre.split(".").map(&:to_i)
    periodo == 1 ? "#{ano}.2" : "#{ano + 1}.1"
  end

  def vigente? = self == self.class.vigente
  def ==(outro) = outro.is_a?(Quadro) && id.present? && outro.id == id
  alias eql? ==
  def hash = id.hash
  def to_s = semestre.to_s

  private

  def semestre_unico
    return unless self.class.all.any? { |quadro| quadro.semestre == semestre && quadro.id != id }

    errors.add(:semestre, "já existe")
  end
end
```

- [ ] **Step 7: Implementar `Projeto`**

Crie `app/models/projeto.rb`:

```ruby
# Fase 1: model em memória (ActiveModel). Na fase 2 vira ApplicationRecord com a mesma interface.
class Projeto
  include ActiveModel::Model
  include ActiveModel::Attributes

  STATUS = %w[nao_iniciado em_andamento concluido nao_finalizado].freeze
  ROTULOS_STATUS = {
    "nao_iniciado" => "Não iniciado",
    "em_andamento" => "Em andamento",
    "concluido" => "Concluído",
    "nao_finalizado" => "Não finalizado"
  }.freeze
  CAMPOS_TEXTO = %i[nome professor_cliente aluno_solicitante curso_setor_solicitante finalidade orientador].freeze
  COLUNAS_ORDENAVEIS = %w[nome professor devs status].freeze
  ATRIBUTO_POR_COLUNA = { "nome" => :nome, "professor" => :professor_cliente, "devs" => :devs_texto }.freeze

  attribute :id, :integer
  attribute :quadro_id, :integer
  CAMPOS_TEXTO.each { |campo| attribute campo, :string }
  attribute :devs_responsaveis, default: -> { [] }
  attribute :status, :string, default: "nao_iniciado"

  validates :nome, presence: { message: "não pode ficar em branco" }
  validates :status, inclusion: { in: STATUS, message: "não é válido" }

  STATUS.each { |valor| define_method(:"#{valor}?") { status == valor } }

  class << self
    def all = DadosMock.projetos

    def find(id)
      all.find { |projeto| projeto.id == id.to_i } || raise(RegistroNaoEncontrado, "Projeto #{id} não encontrado")
    end

    def rotulo_status(status) = ROTULOS_STATUS.fetch(status.to_s, status.to_s)

    def normalizar(texto)
      texto.to_s.unicode_normalize(:nfd).gsub(/\p{Mn}/, "").downcase.strip
    end

    def filtrar(projetos, q: nil, status: nil, sort: nil, dir: nil)
      resultado = projetos
      resultado = resultado.select { |projeto| projeto.status == status } if STATUS.include?(status)
      resultado = resultado.select { |projeto| projeto.corresponde?(q) } if q.present?
      ordenar(resultado, sort, dir)
    end

    private

    def ordenar(projetos, coluna, direcao)
      chave = if coluna == "status"
        ->(projeto) { STATUS.index(projeto.status) }
      else
        atributo = ATRIBUTO_POR_COLUNA.fetch(coluna, :nome)
        ->(projeto) { normalizar(projeto.public_send(atributo)).presence }
      end

      com_valor, vazios = projetos.partition { |projeto| !chave.call(projeto).nil? }
      ordenados = com_valor.sort_by { |projeto| [chave.call(projeto), projeto.id] }
      ordenados.reverse! if direcao == "desc"
      ordenados + vazios.sort_by(&:id)
    end
  end

  def save
    CAMPOS_TEXTO.each { |campo| public_send(:"#{campo}=", public_send(campo).to_s.strip.presence) }
    return false unless valid?

    DadosMock.salvar_projeto(self)
    true
  end

  def update(atributos)
    assign_attributes(atributos)
    save
  end

  def persisted? = id.present?
  def quadro = Quadro.find(quadro_id)
  def rotulo_status = self.class.rotulo_status(status)
  def devs_texto = devs_responsaveis.join(", ")

  def devs_texto=(texto)
    self.devs_responsaveis = texto.to_s.split(",").map(&:strip).reject(&:empty?)
  end

  def corresponde?(termo)
    alvo = self.class.normalizar(termo)
    [nome, professor_cliente, devs_texto].any? { |valor| self.class.normalizar(valor).include?(alvo) }
  end
end
```

- [ ] **Step 8: Rodar e confirmar que passa**

Rode `make test`. O esperado é que todos os testes de `QuadroTest` e `ProjetoTest` passem.

- [ ] **Step 9: Commit**

```bash
git add app/models test/test_helper.rb test/models
git commit -m "Models mock em memória de Quadro e Projeto com semente do quadro físico

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Layout, cabeçalho e helpers de apresentação

**Files:**
- Modify: `app/views/layouts/application.html.erb`
- Create: `app/helpers/projetos_helper.rb`
- Modify: `app/helpers/application_helper.rb`
- Test: `test/helpers/projetos_helper_test.rb`, `test/helpers/application_helper_test.rb`

**Interfaces:**
- Consumes: `Projeto#rotulo_status`, `Projeto#status` (Task 2)
- Produces:
  - `valor_ou_traco(valor)` → html_safe String ("—" em cinza quando o valor está em branco)
  - `pilula_status(projeto)` → `<span>` com as classes do status
  - `campos_detalhe(projeto)` → `Array<[rotulo, valor]>`
  - Um layout com `<main>` e as mensagens de flash

- [ ] **Step 1: Testes que falham**

`test/helpers/application_helper_test.rb`:

```ruby
require "test_helper"

class ApplicationHelperTest < ActionView::TestCase
  test "valor_ou_traco devolve o valor ou um traço cinza" do
    assert_equal "Tacy", valor_ou_traco("Tacy")
    assert_includes valor_ou_traco(nil), "—"
    assert_includes valor_ou_traco(""), "text-gray-400"
  end
end
```

`test/helpers/projetos_helper_test.rb`:

```ruby
require "test_helper"

class ProjetosHelperTest < ActionView::TestCase
  test "pílulas usam os tons de contraste AA da paleta" do
    {
      "nao_iniciado" => ["bg-gray-100", "text-gray-700", "Não iniciado"],
      "em_andamento" => ["bg-secondary-100", "text-secondary-800", "Em andamento"],
      "concluido" => ["bg-primary-100", "text-primary-700", "Concluído"],
      "nao_finalizado" => ["bg-accent-100", "text-accent-800", "Não finalizado"]
    }.each do |status, esperados|
      html = pilula_status(Projeto.new(status: status))
      esperados.each { |trecho| assert_includes html, trecho }
    end
  end

  test "campos_detalhe lista os campos na ordem do painel" do
    rotulos = campos_detalhe(Projeto.new(devs_texto: "Ana")).map(&:first)
    assert_equal ["Curso/setor solicitante", "Professor/cliente", "Aluno solicitante",
                  "Dev(s) responsável(is)", "Finalidade", "Orientador"], rotulos
  end
end
```

- [ ] **Step 2: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `NoMethodError: undefined method 'valor_ou_traco'`.

- [ ] **Step 3: Implementar os helpers**

`app/helpers/application_helper.rb`:

```ruby
module ApplicationHelper
  def valor_ou_traco(valor)
    valor.presence || tag.span("—", class: "text-gray-400")
  end
end
```

`app/helpers/projetos_helper.rb`:

```ruby
module ProjetosHelper
  CLASSES_STATUS = {
    "nao_iniciado" => "bg-gray-100 text-gray-700",
    "em_andamento" => "bg-secondary-100 text-secondary-800",
    "concluido" => "bg-primary-100 text-primary-700",
    "nao_finalizado" => "bg-accent-100 text-accent-800"
  }.freeze

  def pilula_status(projeto)
    tag.span(projeto.rotulo_status,
      class: "inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium #{CLASSES_STATUS.fetch(projeto.status, CLASSES_STATUS['nao_iniciado'])}")
  end

  def campos_detalhe(projeto)
    [
      ["Curso/setor solicitante", projeto.curso_setor_solicitante],
      ["Professor/cliente", projeto.professor_cliente],
      ["Aluno solicitante", projeto.aluno_solicitante],
      ["Dev(s) responsável(is)", projeto.devs_texto],
      ["Finalidade", projeto.finalidade],
      ["Orientador", projeto.orientador]
    ]
  end
end
```

- [ ] **Step 4: Layout**

Substitua `app/views/layouts/application.html.erb` por:

```erb
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <title><%= content_for(:title) || "Projetos CITEC" %></title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <%= csrf_meta_tags %>
    <%= csp_meta_tag %>
    <%= yield :head %>
    <link rel="icon" href="<%= image_path("logo-cesmac-citec.png") %>" type="image/png">
    <%= stylesheet_link_tag :app, "data-turbo-track": "reload" %>
    <%= javascript_importmap_tags %>
  </head>

  <body class="min-h-screen bg-white text-gray-900 antialiased">
    <header class="border-b-2 border-primary bg-white">
      <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
        <%= link_to root_path, class: "flex items-center gap-3" do %>
          <%= image_tag "logo-cesmac-citec.png", alt: "", class: "h-8 w-auto" %>
          <span class="text-sm font-semibold tracking-wide text-primary">CESMAC · CITEC</span>
        <% end %>
      </div>
    </header>

    <% flash.each do |tipo, mensagem| %>
      <div role="status" class="mx-auto mt-4 max-w-6xl px-4 sm:px-6 lg:px-8">
        <p class="rounded-md px-4 py-2 text-sm <%= tipo.to_s == "alert" ? "bg-accent-100 text-accent-900" : "bg-primary-100 text-primary-700" %>"><%= mensagem %></p>
      </div>
    <% end %>

    <main><%= yield %></main>
  </body>
</html>
```

A logo tem 34×32 px, por isso fica em `h-8`. Não amplie além disso para não pixelar.

- [ ] **Step 5: Rodar e confirmar que passa**

Rode `make test`. O esperado é PASS.

- [ ] **Step 6: Commit**

```bash
git add app/views/layouts app/helpers test/helpers
git commit -m "Layout com cabeçalho da marca e helpers de status e detalhe

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 4: Tela do quadro (tabela, busca, filtro, ordenação)

**Files:**
- Modify: `config/routes.rb`
- Create: `app/controllers/concerns/carrega_quadro.rb`, `app/controllers/quadros_controller.rb`
- Create: `app/helpers/quadros_helper.rb`
- Create: `app/views/quadros/show.html.erb`, `_quadro.html.erb`, `_seletor.html.erb`, `_ferramentas.html.erb`, `_tabela.html.erb`
- Create: `app/views/projetos/_linha.html.erb`
- Create: `app/javascript/controllers/envio_automatico_controller.js`
- Test: `test/controllers/quadros_controller_test.rb`

**Interfaces:**
- Consumes: os models (Task 2) e `valor_ou_traco`/`pilula_status` (Task 3)
- Produces:
  - O concern `CarregaQuadro#carregar_quadro(quadro)`, que define `@quadro`, `@quadros`, `@filtros` (Hash com as chaves opcionais `:q`, `:status`, `:sort`, `:dir`), `@projetos` e `@contagens`
  - O partial de layout `quadros/quadro`, que faz `yield` do conteúdo do painel dentro de `turbo-frame#painel`
  - O partial `projetos/linha` (local `projeto`, com id `dom_id(projeto, :linha)`)
  - Os ids de DOM `projetos-linhas`, `vazio`, `contador_todos` e `contador_<status>`
  - As rotas `root`, `quadro_path`, `quadros_path`, `new_quadro_projeto_path`, `quadro_projetos_path`, `projeto_path` e `edit_projeto_path`
  - O controller Stimulus `envio-automatico`, com as ações `agora` e `comAtraso`

- [ ] **Step 1: Rotas** (as ações de projetos e o create de quadros ganham controller nas tasks seguintes)

`config/routes.rb`:

```ruby
Rails.application.routes.draw do
  get "up" => "rails/health#show", as: :rails_health_check

  root "quadros#show"
  resources :quadros, only: %i[show create] do
    resources :projetos, only: %i[new create]
  end
  resources :projetos, only: %i[show edit update]
end
```

- [ ] **Step 2: Testes de integração que falham**

`test/controllers/quadros_controller_test.rb`:

```ruby
require "test_helper"

class QuadrosControllerTest < ActionDispatch::IntegrationTest
  test "raiz mostra o quadro vigente" do
    get root_path
    assert_response :success
    assert_select "summary", /2026\.2/
    assert_select "#projetos-linhas a", text: /Identifica foto/
    assert_select "#projetos-linhas a", text: /AgilPlack/, count: 0
  end

  test "raiz cria o quadro do semestre atual quando não existe nenhum" do
    DadosMock.limpar!
    travel_to Date.new(2026, 9, 24) do
      get root_path
    end
    assert_response :success
    assert_select "summary", /2026\.2/
    assert_select "#vazio", /Nenhum projeto neste semestre/
  end

  test "quadro antigo mostra aviso com link para o vigente" do
    get quadro_path(quadro_do_semestre("2026.1"))
    assert_response :success
    assert_select "p", /não é o vigente/
    assert_select "#projetos-linhas a", text: /AgilPlack/
  end

  test "quadro inexistente responde 404" do
    get quadro_path(id: 999)
    assert_response :not_found
  end

  test "filtra por status e marca o filtro ativo" do
    get root_path, params: { status: "concluido" }
    assert_select "#projetos-linhas a", text: /Identifica foto/
    assert_select "#projetos-linhas a", text: /Sist\. Gestor/, count: 0
    assert_select "input[type=radio][name=status][value=concluido][checked]"
  end

  test "busca por texto sem acento" do
    get root_path, params: { q: "inclusao" }
    assert_select "#projetos-linhas a", count: 1
    assert_select "#projetos-linhas a", text: /Inclusão digital/
  end

  test "busca sem resultado mostra estado vazio com limpar filtros" do
    get root_path, params: { q: "%" }
    assert_select "#vazio", /Nenhum projeto encontrado/
    assert_select "#vazio a", text: "Limpar filtros"
  end

  test "ordena por nome desc" do
    get root_path, params: { sort: "nome", dir: "desc" }
    corpo = response.body
    assert corpo.index("Software p/ avaliação") < corpo.index("Badges p/ alunos"), "Software deveria vir antes de Badges"
  end

  test "sort e dir arbitrários não quebram" do
    get root_path, params: { sort: "; drop table", dir: "xyz" }
    assert_response :success
  end

  test "contadores por status" do
    get root_path
    quadro = quadro_do_semestre("2026.2")
    assert_select "#contador_todos", quadro.projetos.size.to_s
    assert_select "#contador_em_andamento", quadro.contagens_por_status["em_andamento"].to_s
  end

  test "linha abre o painel via turbo frame" do
    get root_path
    projeto = projeto_chamado("Identifica foto")
    assert_select "a#linha_projeto_#{projeto.id}[href='#{projeto_path(projeto)}'][data-turbo-frame=painel]"
  end

  test "dev vazio aparece como traço" do
    get root_path, params: { q: "Badges" }
    assert_select "#projetos-linhas a span", text: "—"
  end
end
```

- [ ] **Step 3: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `uninitialized constant QuadrosController`.

- [ ] **Step 4: Concern e controller**

`app/controllers/concerns/carrega_quadro.rb`:

```ruby
module CarregaQuadro
  extend ActiveSupport::Concern

  PARAMETROS_FILTRO = %i[q status sort dir].freeze

  private

  def carregar_quadro(quadro)
    @quadro = quadro
    @quadros = Quadro.recentes_primeiro
    @filtros = params.slice(*PARAMETROS_FILTRO).permit(*PARAMETROS_FILTRO).to_h.symbolize_keys
    @projetos = Projeto.filtrar(quadro.projetos, **@filtros)
    @contagens = quadro.contagens_por_status
  end
end
```

`app/controllers/quadros_controller.rb`:

```ruby
class QuadrosController < ApplicationController
  include CarregaQuadro

  def show
    carregar_quadro(params[:id] ? Quadro.find(params[:id]) : Quadro.vigente!)
  end
end
```

- [ ] **Step 5: Helper de ordenação**

`app/helpers/quadros_helper.rb`:

```ruby
module QuadrosHelper
  def link_ordenacao(rotulo, coluna, quadro:, filtros:)
    coluna_atual = filtros[:sort].presence_in(Projeto::COLUNAS_ORDENAVEIS) || "nome"
    ativa = coluna_atual == coluna
    descendente = ativa && filtros[:dir] == "desc"
    seta = ativa ? (descendente ? "↓" : "↑") : "↕"

    link_to quadro_path(quadro, filtros.merge(sort: coluna, dir: descendente ? "asc" : (ativa ? "desc" : "asc"))),
      class: "inline-flex items-center gap-1 hover:text-primary-700",
      aria: { sort: (ativa ? (descendente ? "descending" : "ascending") : nil) } do
      safe_join([rotulo, tag.span(seta, class: ativa ? "text-primary" : "text-gray-400", aria: { hidden: true })])
    end
  end
end
```

A regra é esta: clicar numa coluna inativa ordena crescente. Clicar na coluna ativa crescente inverte para decrescente, e clicar na ativa decrescente volta para crescente.

- [ ] **Step 6: Controller Stimulus de envio automático**

`app/javascript/controllers/envio_automatico_controller.js`:

```js
import { Controller } from "@hotwired/stimulus"

// Envia o formulário sozinho: na hora (radio/select) ou após uma pausa na digitação (busca).
export default class extends Controller {
  static values = { atraso: { type: Number, default: 300 } }

  disconnect() {
    clearTimeout(this.timeout)
  }

  agora() {
    clearTimeout(this.timeout)
    this.element.requestSubmit()
  }

  comAtraso() {
    clearTimeout(this.timeout)
    this.timeout = setTimeout(() => this.element.requestSubmit(), this.atrasoValue)
  }
}
```

O `stimulus-rails` registra o controller automaticamente pelo nome do arquivo (`eagerLoadControllersFrom`).

- [ ] **Step 7: Views**

`app/views/quadros/show.html.erb`:

```erb
<% content_for :title, "Projetos #{@quadro}" %>
<%= render layout: "quadros/quadro" do %><% end %>
```

`app/views/quadros/_quadro.html.erb` (partial de layout: o `yield` é o conteúdo do painel):

```erb
<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
  <% unless @quadro.vigente? %>
    <p class="mb-4 rounded-md border border-accent bg-accent-100 px-4 py-2 text-sm text-accent-900">
      Você está vendo o quadro <strong><%= @quadro %></strong>, que não é o vigente.
      <%= link_to "Ir para o vigente", root_path, class: "font-semibold underline" %>
    </p>
  <% end %>

  <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
    <div class="flex items-baseline gap-3">
      <h1 class="text-3xl font-bold tracking-wide text-primary">PROJETOS</h1>
      <%= render "quadros/seletor" %>
    </div>
    <%= link_to "+ Novo projeto", new_quadro_projeto_path(@quadro),
          class: "botao-primario w-full md:w-auto",
          data: { turbo_frame: "painel", turbo_action: "advance" } %>
  </div>

  <%= render "quadros/ferramentas" %>

  <%= turbo_frame_tag "tabela", data: { turbo_action: "advance" } do %>
    <%= render "quadros/tabela" %>
  <% end %>

  <%= turbo_frame_tag "painel" do %><%= yield %><% end %>
</div>
```

`app/views/quadros/_seletor.html.erb`:

```erb
<details class="relative">
  <summary class="flex cursor-pointer list-none items-center gap-1 rounded-md px-2 py-1 text-2xl font-semibold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary">
    <%= @quadro %> <span class="text-base text-primary" aria-hidden="true">▾</span>
    <span class="sr-only">Trocar semestre</span>
  </summary>
  <div class="absolute left-0 z-30 mt-2 w-64 rounded-md border border-gray-200 bg-white py-1 shadow-lg">
    <% @quadros.each_with_index do |quadro, indice| %>
      <%= link_to quadro_path(quadro),
            class: "flex items-center justify-between px-4 py-2 text-sm hover:bg-primary-50 #{quadro == @quadro ? 'font-semibold text-primary' : 'text-gray-800'}",
            aria: { current: (quadro == @quadro ? "page" : nil) } do %>
        <span><%= quadro %><% if indice.zero? %> <span class="text-xs font-normal text-gray-500">vigente</span><% end %></span>
        <% if quadro == @quadro %><span aria-hidden="true">✓</span><% end %>
      <% end %>
    <% end %>
    <div class="my-1 border-t border-gray-200"></div>
    <% proximo = Quadro.proximo_semestre_sugerido %>
    <%= button_to "+ Novo semestre (#{proximo})", quadros_path,
          params: { semestre: proximo },
          form: { data: { turbo_confirm: "Criar quadro #{proximo}? Os projetos de #{@quadros.first} continuam no histórico." } },
          class: "block w-full px-4 py-2 text-left text-sm font-medium text-primary hover:bg-primary-50" %>
  </div>
</details>
```

`app/views/quadros/_ferramentas.html.erb`:

```erb
<%= form_with url: quadro_path(@quadro), method: :get, class: "mt-6 space-y-3",
      data: { controller: "envio-automatico", turbo_frame: "tabela", turbo_action: "advance" } do |f| %>
  <%= f.label :q, "Buscar", class: "sr-only" %>
  <%= f.search_field :q, value: @filtros[:q], placeholder: "Buscar projeto, dev, professor…", autocomplete: "off",
        data: { action: "input->envio-automatico#comAtraso" },
        class: "w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:outline-2 focus:outline-primary md:max-w-md" %>

  <fieldset class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0">
    <legend class="sr-only">Filtrar por status</legend>
    <% opcoes = [["", "Todos", "todos", @contagens.values.sum]] +
                Projeto::STATUS.map { |status| [status, Projeto.rotulo_status(status), status, @contagens[status]] } %>
    <% opcoes.each do |valor, rotulo, chave, contagem| %>
      <label class="shrink-0">
        <%= radio_button_tag :status, valor, @filtros[:status].to_s == valor, class: "peer sr-only",
              data: { action: "change->envio-automatico#agora" } %>
        <span class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:border-primary-300 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
          <%= rotulo %> <span id="contador_<%= chave %>" class="font-semibold"><%= contagem %></span>
        </span>
      </label>
    <% end %>
  </fieldset>

  <%= hidden_field_tag :sort, @filtros[:sort], id: nil %>
  <%= hidden_field_tag :dir, @filtros[:dir], id: nil %>
<% end %>
```

`app/views/quadros/_tabela.html.erb`:

```erb
<div class="mt-4">
  <div class="hidden border-b-2 border-primary px-2 pb-2 text-sm font-semibold text-primary md:grid md:grid-cols-[2fr_1.2fr_1.2fr_9rem] md:gap-4">
    <span><%= link_ordenacao "Nome do projeto", "nome", quadro: @quadro, filtros: @filtros %></span>
    <span><%= link_ordenacao "Professor/cliente", "professor", quadro: @quadro, filtros: @filtros %></span>
    <span><%= link_ordenacao "Dev(s)", "devs", quadro: @quadro, filtros: @filtros %></span>
    <span><%= link_ordenacao "Status", "status", quadro: @quadro, filtros: @filtros %></span>
  </div>

  <div id="projetos-linhas" class="border-t border-primary-200 md:border-t-0">
    <%= render partial: "projetos/linha", collection: @projetos, as: :projeto %>
  </div>

  <% if @projetos.empty? %>
    <div id="vazio" class="mt-4 rounded-md border border-dashed border-primary-200 px-6 py-12 text-center">
      <% if @filtros[:q].present? || @filtros[:status].present? %>
        <p class="text-gray-700">Nenhum projeto encontrado.</p>
        <%= link_to "Limpar filtros", quadro_path(@quadro), class: "mt-2 inline-block text-sm font-semibold text-primary underline", data: { turbo_frame: "_top" } %>
      <% else %>
        <p class="text-gray-700">Nenhum projeto neste semestre.</p>
        <%= link_to "+ Novo projeto", new_quadro_projeto_path(@quadro), class: "botao-primario mt-4",
              data: { turbo_frame: "painel", turbo_action: "advance" } %>
      <% end %>
    </div>
  <% end %>
</div>
```

`app/views/projetos/_linha.html.erb`:

```erb
<%= link_to projeto_path(projeto), id: dom_id(projeto, :linha),
      data: { turbo_frame: "painel", turbo_action: "advance" },
      class: "grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 border-b border-primary-200 px-2 py-3 hover:bg-primary-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary md:grid-cols-[2fr_1.2fr_1.2fr_9rem] md:items-center md:gap-4" do %>
  <span class="col-start-1 line-clamp-2 font-medium text-gray-900"><%= projeto.nome %></span>
  <span class="col-start-1 row-start-2 text-sm text-gray-600 md:col-start-2 md:row-start-1 md:text-base md:text-gray-800">
    <span class="md:hidden">Prof.: </span><%= valor_ou_traco(projeto.professor_cliente) %>
  </span>
  <span class="col-start-1 row-start-3 text-sm text-gray-600 md:col-start-3 md:row-start-1 md:text-base md:text-gray-800">
    <span class="md:hidden">Dev: </span><%= valor_ou_traco(projeto.devs_texto) %>
  </span>
  <span class="col-start-2 row-span-3 row-start-1 self-start md:col-start-4 md:row-span-1 md:self-center">
    <%= pilula_status(projeto) %>
  </span>
<% end %>
```

- [ ] **Step 8: Rodar e confirmar que passa**

Rode `make test`. O esperado é que todos os testes passem.

- [ ] **Step 9: Conferir no navegador**

Rode `make start` e abra `http://localhost:3000`. Confira:

1. A tabela lembra a planilha do quadro físico.
2. A busca filtra enquanto você digita, sem perder o foco.
3. Os filtros mudam na hora e os contadores aparecem.
4. Clicar num cabeçalho ordena.
5. Em ~375px (DevTools), as linhas empilham e os filtros rolam na horizontal.

- [ ] **Step 10: Commit**

```bash
git add config/routes.rb app/controllers app/helpers/quadros_helper.rb app/views/quadros app/views/projetos/_linha.html.erb app/javascript/controllers/envio_automatico_controller.js test/controllers/quadros_controller_test.rb
git commit -m "Tela do quadro em estilo planilha com busca, filtro por status e ordenação

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 5: Virada de semestre

**Files:**
- Modify: `app/controllers/quadros_controller.rb`
- Test: `test/controllers/quadros_controller_test.rb`

**Interfaces:**
- Consumes: `Quadro.proximo_semestre_sugerido` e `Quadro.create` (Task 2). O botão do seletor (Task 4) envia `semestre`.
- Produces: `POST /quadros` com `semestre=AAAA.N`. Quando dá certo, redireciona para `root` com notice. Quando não, redireciona para `root` com alert.

- [ ] **Step 1: Testes que falham** (acrescente a `QuadrosControllerTest`)

```ruby
  test "novo semestre cria o próximo quadro, que vira o vigente" do
    post quadros_path, params: { semestre: "2027.1" }
    assert_redirected_to root_path
    follow_redirect!
    assert_select "summary", /2027\.1/
    assert_select "#vazio", /Nenhum projeto neste semestre/
    assert quadro_do_semestre("2026.2").projetos.any?, "histórico preservado"
  end

  test "duplo clique não cria semestre a mais" do
    post quadros_path, params: { semestre: "2027.1" }
    post quadros_path, params: { semestre: "2027.1" }
    assert_redirected_to root_path
    assert_equal "O próximo semestre é 2027.2. Atualize a página e tente de novo.", flash[:alert]
    assert_equal %w[2027.1 2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
  end

  test "semestre fora de sequência é recusado" do
    post quadros_path, params: { semestre: "2030.1" }
    assert_equal %w[2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
  end
```

- [ ] **Step 2: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `The action 'create' could not be found`.

- [ ] **Step 3: Implementar**

Em `app/controllers/quadros_controller.rb`, acrescente:

```ruby
  def create
    esperado = Quadro.proximo_semestre_sugerido
    unless params[:semestre] == esperado
      return redirect_to root_path, alert: "O próximo semestre é #{esperado}. Atualize a página e tente de novo."
    end

    quadro = Quadro.create(semestre: esperado)
    if quadro.persisted?
      redirect_to root_path, notice: "Quadro #{quadro} criado. Os semestres anteriores continuam no histórico."
    else
      redirect_to root_path, alert: "Não foi possível criar o quadro #{esperado}: #{quadro.errors.full_messages.to_sentence}"
    end
  end
```

- [ ] **Step 4: Rodar e confirmar que passa**

Rode `make test`. O esperado é PASS.

- [ ] **Step 5: Commit**

```bash
git add app/controllers/quadros_controller.rb test/controllers/quadros_controller_test.rb
git commit -m "Virada de semestre pelo seletor, à prova de duplo clique

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 6: Painel de detalhe

**Files:**
- Create: `app/controllers/projetos_controller.rb`
- Create: `app/views/projetos/show.html.erb`, `_no_painel.html.erb`, `_painel.html.erb`, `_detalhe.html.erb`
- Create: `app/javascript/controllers/painel_controller.js`
- Test: `test/controllers/projetos_controller_test.rb`

**Interfaces:**
- Consumes: `CarregaQuadro#carregar_quadro` e o partial de layout `quadros/quadro` (Task 4), além de `campos_detalhe`, `valor_ou_traco` e `pilula_status` (Task 3)
- Produces:
  - O partial de layout `projetos/no_painel`: com requisição de frame, renderiza só `turbo-frame#painel`, e sem ela, o quadro inteiro com o painel preenchido
  - O partial de layout `projetos/painel` (locals `titulo`, `quadro`)
  - O partial `projetos/detalhe` (local `projeto`), que contém `div#status_projeto_<id>`
  - O método privado `ProjetosController#preparar_pagina(quadro)`
  - O controller Stimulus `painel`, com a ação `fechar`

- [ ] **Step 1: Testes que falham**

`test/controllers/projetos_controller_test.rb`:

```ruby
require "test_helper"

class ProjetosControllerTest < ActionDispatch::IntegrationTest
  FRAME = { "Turbo-Frame" => "painel" }.freeze

  test "detalhe via frame traz só o painel com todos os campos" do
    projeto = projeto_chamado("Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)")
    get projeto_path(projeto), headers: FRAME
    assert_response :success
    assert_select "turbo-frame#painel h2", /Inclusão digital/
    assert_select "turbo-frame#tabela", count: 0
    assert_select "dt", "Aluno solicitante"
    assert_select "dd", "Carlos Silva"
    assert_select "dd", "João Lima, Rafa Torres"
    assert_select "a[href='#{edit_projeto_path(projeto)}']", "Editar"
  end

  test "campo vazio no detalhe aparece como traço" do
    get projeto_path(projeto_chamado("S/N")), headers: FRAME
    assert_select "dd span", text: "—"
  end

  test "link direto renderiza o quadro do projeto com o painel aberto" do
    projeto = projeto_chamado("AgilPlack")
    get projeto_path(projeto)
    assert_response :success
    assert_select "summary", /2026\.1/
    assert_select "turbo-frame#tabela"
    assert_select "turbo-frame#painel h2", "AgilPlack"
  end

  test "projeto inexistente responde 404" do
    get projeto_path(id: 999)
    assert_response :not_found
  end
end
```

- [ ] **Step 2: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `uninitialized constant ProjetosController`.

- [ ] **Step 3: Controller**

`app/controllers/projetos_controller.rb`:

```ruby
class ProjetosController < ApplicationController
  include CarregaQuadro

  before_action :definir_projeto, only: %i[show]

  def show
    preparar_pagina(@projeto.quadro)
  end

  private

  def definir_projeto
    @projeto = Projeto.find(params[:id])
  end

  # Requisição do frame "painel" só precisa do painel; acesso direto pela URL precisa do quadro inteiro atrás.
  def preparar_pagina(quadro)
    carregar_quadro(quadro) unless turbo_frame_request?
  end
end
```

- [ ] **Step 4: Views**

`app/views/projetos/_no_painel.html.erb`:

```erb
<% if turbo_frame_request? %>
  <%= turbo_frame_tag "painel" do %><%= yield %><% end %>
<% else %>
  <%= render layout: "quadros/quadro" do %><%= yield %><% end %>
<% end %>
```

`app/views/projetos/_painel.html.erb`:

```erb
<div class="fixed inset-0 z-40" data-controller="painel"
     data-painel-url-fechar-value="<%= quadro_path(quadro) %>"
     data-action="keydown.esc@window->painel#fechar">
  <div class="absolute inset-0 bg-gray-900/30" data-action="click->painel#fechar" aria-hidden="true"></div>
  <aside role="dialog" aria-modal="true" aria-labelledby="painel-titulo"
         class="absolute inset-y-0 right-0 flex w-full flex-col overflow-y-auto bg-white shadow-xl md:max-w-md">
    <div class="flex items-start justify-between gap-4 border-b border-primary-200 px-5 py-4">
      <div class="min-w-0">
        <h2 id="painel-titulo" class="text-lg font-semibold text-primary"><%= titulo %></h2>
        <p class="text-sm text-gray-500"><%= quadro %></p>
      </div>
      <button type="button" data-painel-target="fechar" data-action="painel#fechar" aria-label="Fechar"
              class="shrink-0 rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-primary">✕</button>
    </div>
    <div class="flex-1 px-5 py-4"><%= yield %></div>
  </aside>
</div>
```

`app/views/projetos/_detalhe.html.erb`:

```erb
<%= render layout: "projetos/painel", locals: { titulo: projeto.nome, quadro: projeto.quadro } do %>
  <div id="<%= dom_id(projeto, :status) %>">
    <p class="text-xs font-semibold uppercase tracking-wide text-primary-700">Status</p>
    <p class="mt-1"><%= pilula_status(projeto) %></p>
  </div>

  <dl class="mt-5 space-y-4 border-t border-primary-200 pt-5">
    <% campos_detalhe(projeto).each do |rotulo, valor| %>
      <div>
        <dt class="text-xs font-semibold uppercase tracking-wide text-primary-700"><%= rotulo %></dt>
        <dd class="mt-0.5 text-gray-900"><%= valor_ou_traco(valor) %></dd>
      </div>
    <% end %>
  </dl>

  <div class="mt-8 flex justify-end">
    <%= link_to "Editar", edit_projeto_path(projeto), class: "botao-primario" %>
  </div>
<% end %>
```

`app/views/projetos/show.html.erb`:

```erb
<% content_for :title, @projeto.nome %>
<%= render layout: "projetos/no_painel" do %>
  <%= render "projetos/detalhe", projeto: @projeto %>
<% end %>
```

- [ ] **Step 5: Stimulus do painel**

`app/javascript/controllers/painel_controller.js`:

```js
import { Controller } from "@hotwired/stimulus"

// Fecha o painel lateral (✕, Esc ou clique no fundo) e devolve a URL para a do quadro.
export default class extends Controller {
  static targets = ["fechar"]
  static values = { urlFechar: String }

  connect() {
    this.fecharTarget.focus({ preventScroll: true })
  }

  fechar() {
    const frame = this.element.closest("turbo-frame")
    frame.removeAttribute("src") // permite reabrir o mesmo projeto em seguida
    frame.replaceChildren()
    window.history.replaceState(window.history.state, "", this.urlFecharValue)
  }
}
```

- [ ] **Step 6: Rodar e confirmar que passa**

Rode `make test`. O esperado é PASS.

- [ ] **Step 7: Conferir no navegador**

1. Clicar numa linha abre o painel à direita e a URL vira `/projetos/N`.
2. ✕, Esc e clique no fundo fecham o painel, e a URL volta para a do quadro.
3. Dá para reabrir o mesmo projeto logo depois.
4. F5 com o painel aberto mantém o painel.
5. No celular, o painel ocupa a tela inteira.

- [ ] **Step 8: Commit**

```bash
git add app/controllers/projetos_controller.rb app/views/projetos app/javascript/controllers/painel_controller.js test/controllers/projetos_controller_test.rb
git commit -m "Painel lateral de detalhe do projeto

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 7: Cadastro, edição e troca de status

**Files:**
- Modify: `app/controllers/projetos_controller.rb`
- Modify: `app/views/projetos/_detalhe.html.erb`, trocando a pílula pelo seletor de status
- Create: `app/views/projetos/new.html.erb`, `edit.html.erb`, `_form.html.erb`, `_form_status.html.erb`, `_contadores.html.erb`, `create.turbo_stream.erb`, `update.turbo_stream.erb`
- Test: `test/controllers/projetos_controller_test.rb`

**Interfaces:**
- Consumes: tudo o que foi produzido nas Tasks 2 a 6
- Produces: `GET new`/`edit` (para o frame ou a página inteira), `POST create` e `PATCH update`, com respostas em turbo_stream ou html e 422 em caso de erro

- [ ] **Step 1: Testes que falham** (acrescente a `ProjetosControllerTest`)

```ruby
  test "novo projeto abre formulário vazio no painel" do
    quadro = quadro_do_semestre("2026.2")
    get new_quadro_projeto_path(quadro), headers: FRAME
    assert_response :success
    assert_select "turbo-frame#painel h2", "Novo projeto"
    assert_select "form[action='#{quadro_projetos_path(quadro)}'] input[name='projeto[nome]']"
    assert_select "input[name='projeto[devs_texto]']"
  end

  test "cria projeto como não iniciado e atualiza tabela, contadores e painel" do
    quadro = quadro_do_semestre("2026.2")
    antes = quadro.projetos.size
    post quadro_projetos_path(quadro), as: :turbo_stream,
      params: { projeto: { nome: "App Novo", professor_cliente: "Lima", devs_texto: "Ana, João" } }
    assert_response :success
    novo = Projeto.all.find { |p| p.nome == "App Novo" }
    assert_equal "nao_iniciado", novo.status
    assert_equal quadro.id, novo.quadro_id
    assert_equal %w[Ana João], novo.devs_responsaveis
    assert_turbo_stream action: "append", target: "projetos-linhas"
    assert_turbo_stream action: "remove", target: "vazio"
    assert_turbo_stream action: "update", target: "contador_todos" do
      assert_select "template", (antes + 1).to_s
    end
    assert_turbo_stream action: "update", target: "painel"
  end

  test "criar sem nome devolve 422 com erro no campo" do
    post quadro_projetos_path(quadro_do_semestre("2026.2")), headers: FRAME,
      params: { projeto: { nome: "" } }
    assert_response :unprocessable_content
    assert_select "turbo-frame#painel", /não pode ficar em branco/
  end

  test "editar abre formulário preenchido" do
    projeto = projeto_chamado("Identifica foto")
    get edit_projeto_path(projeto), headers: FRAME
    assert_select "turbo-frame#painel h2", "Editar projeto"
    assert_select "input[name='projeto[nome]'][value='Identifica foto']"
    assert_select "input[name='projeto[devs_texto]'][value='Bia Rocha']"
  end

  test "atualiza campos e substitui a linha" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { orientador: "Prof. Reis" } }
    assert_response :success
    assert_equal "Prof. Reis", Projeto.find(projeto.id).orientador
    assert_turbo_stream action: "replace", target: "linha_projeto_#{projeto.id}"
    assert_turbo_stream action: "update", target: "painel"
  end

  test "troca de status atualiza contadores" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { status: "em_andamento" } }
    assert_equal "em_andamento", Projeto.find(projeto.id).status
    assert_turbo_stream action: "update", target: "contador_em_andamento"
    assert_turbo_stream action: "update", target: "contador_nao_finalizado"
  end

  test "status inválido responde 422 sem alterar" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), params: { projeto: { status: "invalido" } }
    assert_response :unprocessable_content
    assert_equal "nao_finalizado", Projeto.find(projeto.id).status
  end

  test "não permite trocar o projeto de quadro" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream,
      params: { projeto: { nome: "Identifica foto", quadro_id: quadro_do_semestre("2026.1").id } }
    assert_equal quadro_do_semestre("2026.2").id, Projeto.find(projeto.id).quadro_id
  end

  test "sem turbo, salvar redireciona para o detalhe" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), params: { projeto: { finalidade: "TCC" } }
    assert_redirected_to projeto_path(projeto)
  end

  test "detalhe tem seletor de status que envia sozinho" do
    get projeto_path(projeto_chamado("Identifica foto")), headers: FRAME
    assert_select "form[data-controller=envio-automatico] select[name='projeto[status]'] option[selected][value=concluido]"
  end
```

- [ ] **Step 2: Rodar e confirmar a falha**

Rode `make test`. O esperado é FAIL com `The action 'new' could not be found`.

- [ ] **Step 3: Controller completo**

Substitua `app/controllers/projetos_controller.rb` por:

```ruby
class ProjetosController < ApplicationController
  include CarregaQuadro

  before_action :definir_projeto, only: %i[show edit update]

  def show
    preparar_pagina(@projeto.quadro)
  end

  def new
    quadro = Quadro.find(params[:quadro_id])
    @projeto = Projeto.new(quadro_id: quadro.id)
    preparar_pagina(quadro)
  end

  def create
    quadro = Quadro.find(params[:quadro_id])
    @projeto = Projeto.new(projeto_params.merge(quadro_id: quadro.id))

    if @projeto.save
      responder_salvo
    else
      preparar_pagina(quadro)
      render :new, status: :unprocessable_content
    end
  end

  def edit
    preparar_pagina(@projeto.quadro)
  end

  def update
    if @projeto.update(projeto_params)
      responder_salvo
    else
      preparar_pagina(@projeto.quadro)
      render :edit, status: :unprocessable_content
    end
  end

  private

  def definir_projeto
    @projeto = Projeto.find(params[:id])
  end

  # Requisição do frame "painel" só precisa do painel; acesso direto pela URL precisa do quadro inteiro atrás.
  def preparar_pagina(quadro)
    carregar_quadro(quadro) unless turbo_frame_request?
  end

  def responder_salvo
    respond_to do |format|
      format.turbo_stream
      format.html { redirect_to projeto_path(@projeto) }
    end
  end

  def projeto_params
    params.expect(projeto: %i[nome professor_cliente aluno_solicitante devs_texto
                              curso_setor_solicitante finalidade orientador status])
  end
end
```

- [ ] **Step 4: Formulários**

`app/views/projetos/_form.html.erb`:

```erb
<%= form_with model: projeto, url: (projeto.persisted? ? projeto_path(projeto) : quadro_projetos_path(projeto.quadro_id)),
      class: "space-y-4" do |f| %>
  <% [
       [:nome, "Nome do projeto", :nome, nil],
       [:curso_setor_solicitante, "Curso/setor solicitante", :curso_setor_solicitante, nil],
       [:professor_cliente, "Professor/cliente", :professor_cliente, nil],
       [:aluno_solicitante, "Aluno solicitante", :aluno_solicitante, nil],
       [:devs_texto, "Dev(s) responsável(is)", :devs_responsaveis, "Separe os nomes por vírgula"],
       [:finalidade, "Finalidade", :finalidade, "Ex.: TCC, mestrado, uso interno"],
       [:orientador, "Orientador", :orientador, nil]
     ].each do |campo, rotulo, campo_erro, dica| %>
    <% erros = projeto.errors[campo_erro] %>
    <div>
      <%= f.label campo, rotulo, class: "block text-sm font-medium text-gray-800" %>
      <%= f.text_field campo, required: campo == :nome,
            aria: { invalid: erros.any?, describedby: (erros.any? || dica ? "#{campo}_ajuda" : nil) },
            class: "mt-1 block w-full rounded-md border px-3 py-2 text-sm focus:outline-2 focus:outline-primary #{erros.any? ? 'border-red-600' : 'border-gray-300 focus:border-primary'}" %>
      <% if erros.any? %>
        <p id="<%= campo %>_ajuda" class="mt-1 text-sm text-red-700"><%= erros.to_sentence %></p>
      <% elsif dica %>
        <p id="<%= campo %>_ajuda" class="mt-1 text-xs text-gray-500"><%= dica %></p>
      <% end %>
    </div>
  <% end %>

  <div class="flex justify-end gap-3 pt-2">
    <% if projeto.persisted? %>
      <%= link_to "Cancelar", projeto_path(projeto), class: "botao-secundario" %>
    <% else %>
      <button type="button" class="botao-secundario" data-action="painel#fechar">Cancelar</button>
    <% end %>
    <%= f.submit "Salvar", class: "botao-primario cursor-pointer" %>
  </div>
<% end %>
```

`app/views/projetos/_form_status.html.erb`:

```erb
<%= form_with model: projeto, url: projeto_path(projeto), data: { controller: "envio-automatico" } do |f| %>
  <%= f.label :status, "Status", class: "text-xs font-semibold uppercase tracking-wide text-primary-700" %>
  <%= f.select :status, Projeto::STATUS.map { |status| [Projeto.rotulo_status(status), status] }, {},
        data: { action: "change->envio-automatico#agora" },
        class: "mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary focus:outline-2 focus:outline-primary" %>
<% end %>
```

Em `app/views/projetos/_detalhe.html.erb`, troque o bloco `<div id="<%= dom_id(projeto, :status) %>">…</div>` por:

```erb
  <div id="<%= dom_id(projeto, :status) %>">
    <%= render "projetos/form_status", projeto: projeto %>
  </div>
```

`app/views/projetos/new.html.erb`:

```erb
<% content_for :title, "Novo projeto" %>
<%= render layout: "projetos/no_painel" do %>
  <%= render layout: "projetos/painel", locals: { titulo: "Novo projeto", quadro: Quadro.find(@projeto.quadro_id) } do %>
    <%= render "projetos/form", projeto: @projeto %>
  <% end %>
<% end %>
```

`app/views/projetos/edit.html.erb`:

```erb
<% content_for :title, "Editar #{@projeto.nome}" %>
<%= render layout: "projetos/no_painel" do %>
  <%= render layout: "projetos/painel", locals: { titulo: "Editar projeto", quadro: @projeto.quadro } do %>
    <%= render "projetos/form", projeto: @projeto %>
  <% end %>
<% end %>
```

- [ ] **Step 5: Turbo Streams**

`app/views/projetos/_contadores.html.erb`:

```erb
<% contagens = quadro.contagens_por_status %>
<%= turbo_stream.update "contador_todos", contagens.values.sum.to_s %>
<% contagens.each do |status, total| %>
  <%= turbo_stream.update "contador_#{status}", total.to_s %>
<% end %>
```

`app/views/projetos/create.turbo_stream.erb`:

```erb
<%= turbo_stream.remove "vazio" %>
<%= turbo_stream.append "projetos-linhas", partial: "projetos/linha", locals: { projeto: @projeto } %>
<%= render "projetos/contadores", quadro: @projeto.quadro %>
<%= turbo_stream.update "painel", partial: "projetos/detalhe", locals: { projeto: @projeto } %>
```

`app/views/projetos/update.turbo_stream.erb`:

```erb
<%= turbo_stream.replace dom_id(@projeto, :linha), partial: "projetos/linha", locals: { projeto: @projeto } %>
<%= render "projetos/contadores", quadro: @projeto.quadro %>
<%= turbo_stream.update "painel", partial: "projetos/detalhe", locals: { projeto: @projeto } %>
```

- [ ] **Step 6: Rodar e confirmar que passa**

Rode `make test`. O esperado é que todos os testes passem.

- [ ] **Step 7: Conferir no navegador**

1. "+ Novo projeto" abre o formulário no painel. Salvar sem nome mostra o erro no campo. Salvar com nome insere a linha e atualiza os contadores.
2. Trocar o status no painel atualiza a pílula da linha e os contadores sem recarregar a página.
3. Editar, Salvar e Cancelar funcionam, e Cancelar volta para a leitura.
4. "+ Novo semestre" pede confirmação e abre o quadro novo vazio.
5. Repita tudo em ~375px.

- [ ] **Step 8: Commit**

```bash
git add app/controllers/projetos_controller.rb app/views/projetos test/controllers/projetos_controller_test.rb
git commit -m "Cadastro, edição e troca de status no painel com Turbo Streams

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 8: Revisão final

- [ ] **Step 1:** Rode `make test` e `make lint`. O esperado é tudo verde. Corrija o que o RuboCop apontar e faça um commit separado.
- [ ] **Step 2:** Rode `code-review:code-review` no diff desde `3c90a4e`, conforme as skills do projeto, e aplique as correções confirmadas.
- [ ] **Step 3:** Faça o checklist de navegador das Tasks 4, 6 e 7 de uma vez, no desktop e em ~375px.
- [ ] **Step 4:** Entregue ao usuário com o comando para ver o app (`make start` → http://localhost:3000). Lembre que os dados são mock e somem ao reiniciar.

## Limitações conhecidas (aceitas nesta fase)

- **Ordenar por cabeçalho e depois digitar na busca volta para a ordenação padrão.** Os campos ocultos `sort`/`dir` do formulário só refletem a ordenação que estava ativa quando a página carregou.
- **Depois de criar um projeto, a URL continua em `/quadros/N/projetos/new`**, mesmo com o painel mostrando o detalhe.
- **Um projeto recém-criado entra no fim da tabela**, não na posição da ordenação ativa. Ao recarregar, a ordem se corrige.
- **Os dados mock somem ao reiniciar o servidor ou quando o código de `app/models` é recarregado.**
- **A skill `frontend-citec` ainda descreve o `tailwind.config.js` do Tailwind v3.** No v4, os mesmos tokens moram em `@theme`, no `application.css`. Vale atualizar a skill depois.
