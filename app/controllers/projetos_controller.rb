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
    @projeto = Projeto.new(params_criacao.merge(quadro_id: quadro.id))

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
      # Troca só de status vem do seletor no detalhe (sem os campos do formulário);
      # reabrir :edit esconderia o erro, então mostra de novo o detalhe (show).
      view = somente_status? ? :show : :edit
      render view, status: :unprocessable_content
    end
  end

  private

  def definir_projeto
    @projeto = Projeto.find(params[:id])
  end

  # Requisição do frame "painel" só precisa do painel; acesso direto pela URL precisa do quadro inteiro atrás.
  def preparar_pagina(quadro)
    if turbo_frame_request?
      @filtros = filtros_atuais
    else
      carregar_quadro(quadro)
    end
  end

  def responder_salvo
    respond_to do |format|
      format.turbo_stream
      format.html { redirect_to projeto_path(@projeto) }
    end
  end

  # Novos projetos sempre começam "Não iniciado" (RF08); status só muda depois, via update.
  def params_criacao
    params.expect(projeto: %i[nome professor_cliente aluno_solicitante devs_texto
                              curso_setor_solicitante finalidade orientador])
  end

  def projeto_params
    params.expect(projeto: %i[nome professor_cliente aluno_solicitante devs_texto
                              curso_setor_solicitante finalidade orientador status])
  end

  def somente_status?
    projeto_params.except(:status).empty?
  end
end
