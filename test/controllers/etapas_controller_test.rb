require "test_helper"

class EtapasControllerTest < ActionDispatch::IntegrationTest
  def projeto = projeto_chamado("S/N") # não iniciado, todas as etapas pendentes
  def etapa(nome = "design") = projeto.etapas.find_by!(nome: nome)

  test "trocar o estado atualiza card, status do painel, linha e contadores" do
    patch projeto_etapa_path(projeto, etapa), as: :turbo_stream, params: { etapa: { estado: "em_revisao" } }
    assert_response :success
    assert_equal "em_revisao", etapa.reload.estado
    assert_equal "em_andamento", projeto.status
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}" do
      assert_select "option[selected][value=em_revisao]"
    end
    assert_turbo_stream action: "replace", target: "etapas_pagina_projeto_#{projeto.id}" do
      assert_select "button[aria-pressed=true][value=em_revisao]"
      assert_select "p", /atualizado em/
    end
    assert_turbo_stream action: "replace", target: "status_projeto_#{projeto.id}" do
      assert_select "span", "Em andamento"
    end
    assert_turbo_stream action: "replace", target: "linha_projeto_#{projeto.id}"
    assert_turbo_stream action: "update", target: "contador_em_andamento"
    assert_turbo_stream action: "update", target: "contador_nao_iniciado"
  end

  test "mantém busca e página nos links que voltam" do
    filtros = { q: "S/N", page: "2" }
    patch projeto_etapa_path(projeto, etapa, filtros), as: :turbo_stream, params: { etapa: { estado: "concluida" } }
    assert_turbo_stream action: "replace", target: "linha_projeto_#{projeto.id}" do
      assert_select "a[href='#{projeto_path(projeto, filtros)}']"
    end
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}" do
      assert_select "form[action=?]", projeto_etapa_path(projeto, etapa, filtros)
    end
  end

  test "sem turbo, redireciona para o projeto" do
    patch projeto_etapa_path(projeto, etapa), params: { etapa: { estado: "concluida" } }
    assert_redirected_to projeto_path(projeto)
    assert_equal "concluida", etapa.reload.estado
  end

  test "estado inválido responde 422, mostra o erro no card e não muda nada" do
    patch projeto_etapa_path(projeto, etapa), as: :turbo_stream, params: { etapa: { estado: "talvez" } }
    assert_response :unprocessable_content
    assert_equal "pendente", etapa.reload.estado
    assert_turbo_stream action: "replace", target: "etapas_pagina_projeto_#{projeto.id}", status: :unprocessable_content do
      assert_select "p", text: /não é válido/, count: 1
    end
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}", status: :unprocessable_content do
      assert_select "p", text: /não é válido/, count: 1
    end
    assert_no_match(/status_projeto_/, response.body)
  end

  test "estado inválido sem turbo responde 422" do
    patch projeto_etapa_path(projeto, etapa), params: { etapa: { estado: "talvez" } }
    assert_response :unprocessable_content
  end

  test "etapa de outro projeto não é encontrada" do
    outra = projeto_chamado("Identifica foto").etapas.find_by!(nome: "design")
    patch projeto_etapa_path(projeto, outra), as: :turbo_stream, params: { etapa: { estado: "pendente" } }
    assert_response :not_found
    assert_equal "concluida", outra.reload.estado
  end

  test "só o estado pode ser alterado" do
    patch projeto_etapa_path(projeto, etapa), as: :turbo_stream,
      params: { etapa: { estado: "concluida", nome: "publicacao", projeto_id: projeto_chamado("Identifica foto").id } }
    etapa_salva = Etapa.find(etapa.id)
    assert_equal [ "design", projeto.id ], [ etapa_salva.nome, etapa_salva.projeto_id ]
  end

  test "blocos de etapas são atualizados por morph, com ids estáveis para manter o foco" do
    patch projeto_etapa_path(projeto, etapa), as: :turbo_stream, params: { etapa: { estado: "em_andamento" } }
    %w[resumo pagina].each do |bloco|
      assert_select "turbo-stream[action=replace][method=morph][target=etapas_#{bloco}_projeto_#{projeto.id}]"
    end
    assert_turbo_stream action: "replace", target: "etapas_pagina_projeto_#{projeto.id}" do
      assert_select "button##{dom_id(etapa, :estado_em_andamento)}[aria-pressed=true]"
    end
  end
end
