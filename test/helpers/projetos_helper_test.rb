require "test_helper"

class ProjetosHelperTest < ActionView::TestCase
  test "pílulas usam os tons de contraste AA da paleta" do
    {
      "nao_iniciado" => [ "bg-gray-100", "text-gray-700", "Não iniciado" ],
      "em_andamento" => [ "bg-secondary-100", "text-secondary-800", "Em andamento" ],
      "concluido" => [ "bg-primary-100", "text-primary-700", "Concluído" ],
      "nao_finalizado" => [ "bg-accent-100", "text-accent-800", "Não finalizado" ]
    }.each do |status, esperados|
      html = pilula_status(Projeto.new(status: status))
      esperados.each { |trecho| assert_includes html, trecho }
    end
  end

  test "campos_detalhe lista os campos na ordem do painel" do
    rotulos = campos_detalhe(Projeto.new(devs_texto: "Ana")).map(&:first)
    assert_equal [ "Curso/setor solicitante", "Professor/cliente", "Aluno solicitante",
                  "Dev(s) responsável(is)", "Finalidade", "Orientador" ], rotulos
  end
end
