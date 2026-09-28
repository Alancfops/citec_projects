require "test_helper"

class ProjetosHelperTest < ActionView::TestCase
  test "pílulas usam as cores indicadoras do Figma com contraste AA" do
    {
      "nao_iniciado" => [ "bg-zinc-100", "border-zinc-200", "text-zinc-600", "Não iniciado" ],
      "em_andamento" => [ "bg-secondary-50", "border-secondary-200", "text-secondary-800", "Em andamento" ],
      "concluido" => [ "bg-green-50", "border-green-200", "text-green-700", "Concluído" ],
      "nao_finalizado" => [ "bg-orange-50", "border-orange-100", "text-orange-700", "Não finalizado" ]
    }.each do |status, esperados|
      html = pilula_status(Projeto.new(status: status))
      esperados.each { |trecho| assert_includes html, trecho }
    end
  end

  test "campos_detalhe lista os campos na ordem do painel" do
    rotulos = campos_detalhe(Projeto.new(devs_texto: "Ana")).map(&:first)
    assert_equal [ "Professor/Cliente", "Aluno solicitante", "Dev(s)",
                  "Curso/setor", "Finalidade", "Orientador" ], rotulos
  end
end
