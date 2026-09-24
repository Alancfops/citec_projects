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
      [ "Curso/setor solicitante", projeto.curso_setor_solicitante ],
      [ "Professor/cliente", projeto.professor_cliente ],
      [ "Aluno solicitante", projeto.aluno_solicitante ],
      [ "Dev(s) responsável(is)", projeto.devs_texto ],
      [ "Finalidade", projeto.finalidade ],
      [ "Orientador", projeto.orientador ]
    ]
  end
end
