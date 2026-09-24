require "monitor"

# Store em memória usado enquanto não há banco (fase 1). Some ao reiniciar o servidor.
# Na fase 2, Quadro e Projeto viram Active Record e este arquivo é removido.
module DadosMock
  TRAVA = Monitor.new

  SEMENTE_QUADROS = [
    { id: 1, semestre: "2026.1" },
    { id: 2, semestre: "2026.2" }
  ].freeze

  SEMENTE_PROJETOS = [
    { quadro_id: 1, nome: "AgilPlack", curso_setor_solicitante: "MPPS", finalidade: "Mestrado", status: "concluido", devs_responsaveis: [ "Lucas Pereira" ] },
    { quadro_id: 1, nome: "Prof. I.A.", curso_setor_solicitante: "Interno", finalidade: "Uso interno", status: "concluido" },
    { quadro_id: 1, nome: "Dea+", status: "nao_finalizado" },
    { quadro_id: 1, nome: "Nosso Lar", curso_setor_solicitante: "Externo", status: "concluido", devs_responsaveis: [ "Marina Costa" ] },
    { quadro_id: 2, nome: "Badges p/ alunos Odont.", professor_cliente: "Henrique", curso_setor_solicitante: "Odontologia", finalidade: "TCC" },
    { quadro_id: 2, nome: "Desenv. de um pacote p/ visualização da distribuição anatômica de lesões por acidente em R", professor_cliente: "Marcelo Reis", curso_setor_solicitante: "Odontologia", finalidade: "Pós-graduação", orientador: "Marcelo Reis", status: "em_andamento", devs_responsaveis: [ "Ana Souza" ] },
    { quadro_id: 2, nome: "S/N", professor_cliente: "Audenir", curso_setor_solicitante: "Medicina" },
    { quadro_id: 2, nome: "Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)", professor_cliente: "Tacy", aluno_solicitante: "Carlos Silva", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC", orientador: "Tacy", status: "em_andamento", devs_responsaveis: [ "João Lima", "Rafa Torres" ] },
    { quadro_id: 2, nome: "Mapeamento inteligente de criminalidade em Maceió", professor_cliente: "Wagner", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC" },
    { quadro_id: 2, nome: "Conectanutri: comunicação e nutrição em ambientes digitais baseados em evidência", professor_cliente: "Amanda Maria", curso_setor_solicitante: "Nutrição", finalidade: "TCC", status: "em_andamento", devs_responsaveis: [ "Carla Mendes" ] },
    { quadro_id: 2, nome: "Frontend acessível p/ mulheres: formação técnica com WCAG", professor_cliente: "Tacy", curso_setor_solicitante: "Sistemas de Informação", finalidade: "TCC", status: "concluido", devs_responsaveis: [ "Rafa Torres" ] },
    { quadro_id: 2, nome: "Cosmoquinho – educação e saúde p/ todos", professor_cliente: "Ana Carolina", curso_setor_solicitante: "Medicina" },
    { quadro_id: 2, nome: "Biomedcells 2.0", professor_cliente: "Interno", curso_setor_solicitante: "Biomedicina", finalidade: "Uso interno", status: "em_andamento", devs_responsaveis: [ "Pedro Alves" ] },
    { quadro_id: 2, nome: "Sist. Gestor", professor_cliente: "ProAG", curso_setor_solicitante: "ProAG", finalidade: "Uso interno", status: "nao_finalizado" },
    { quadro_id: 2, nome: "Identifica foto", professor_cliente: "Marketing", curso_setor_solicitante: "Marketing", finalidade: "Uso interno", status: "concluido", devs_responsaveis: [ "Bia Rocha" ] },
    { quadro_id: 2, nome: "Software p/ avaliação funcional do idoso: Sênior Teste Funcional", professor_cliente: "Erika", curso_setor_solicitante: "Fisioterapia", finalidade: "TCC" }
  ].freeze

  class << self
    def quadros = TRAVA.synchronize { dados[:quadros].map(&:dup) }
    def projetos = TRAVA.synchronize { dados[:projetos].map(&:dup) }

    def salvar_quadro(quadro) = salvar(:quadros, quadro)
    def salvar_projeto(projeto) = salvar(:projetos, projeto)

    def transacao(&) = TRAVA.synchronize(&)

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
