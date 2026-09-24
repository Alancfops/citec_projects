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
