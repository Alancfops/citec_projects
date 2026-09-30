class ProjetosController < ApplicationController
  include CarregaQuadro

  CAMPOS_EDITAVEIS = %i[nome professor_cliente aluno_solicitante devs_texto curso_setor_solicitante
                        finalidade finalidade_outro orientador].freeze

  PARAMETROS_BUSCA_GERAL = %i[q status page].freeze

  before_action :definir_projeto, only: %i[show edit update]

  # Busca em todos os semestres. Sem termo não lista nada: a página só pede a busca.
  def index
    @filtros = params.slice(*PARAMETROS_BUSCA_GERAL).permit(*PARAMETROS_BUSCA_GERAL).to_h.symbolize_keys
    resultado = @filtros[:q].present? ? Projeto.busca_geral(**@filtros.slice(:q, :status)) : Projeto.none
    @pagy, @projetos = paginar(resultado, path: projetos_path, params: @filtros)
  end

  # Frame "painel": resumo sobre o quadro; acesso direto: página completa (sem o quadro atrás).
  def show
    @filtros = filtros_atuais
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
      # O status não é editável no formulário: se nada salvou, a pílula mostra o que continua valendo.
      @projeto.restore_attributes([ :status ])
      preparar_pagina(@projeto.quadro)
      # "Não finalizado" vem do botão no detalhe (sem os campos do formulário);
      # reabrir :edit esconderia o erro, então mostra de novo o detalhe (show).
      view = somente_nao_finalizado? ? :show : :edit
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
      format.turbo_stream { @filtros = filtros_atuais }
      format.html { redirect_to projeto_path(@projeto) }
    end
  end

  # Novos projetos sempre começam "Não iniciado" (RF08); status só muda depois, via update.
  def params_criacao
    params.expect(projeto: CAMPOS_EDITAVEIS)
  end

  # Status é calculado pelas etapas; à mão só dá para marcar/desmarcar "Não finalizado".
  def projeto_params
    params.expect(projeto: [ *CAMPOS_EDITAVEIS, :nao_finalizado ])
  end

  def somente_nao_finalizado?
    projeto_params.except(:nao_finalizado).empty?
  end
end
