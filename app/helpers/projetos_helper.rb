module ProjetosHelper
  # Cores indicadoras de status (tipo semáforo), como no Figma — exceção aprovada à paleta da marca.
  CLASSES_STATUS = {
    "nao_iniciado" => "bg-zinc-100 border-zinc-200 text-zinc-600",
    "em_andamento" => "bg-secondary-50 border-secondary-200 text-secondary-800",
    "concluido" => "bg-green-50 border-green-200 text-green-700",
    "nao_finalizado" => "bg-orange-50 border-orange-100 text-orange-700"
  }.freeze

  def classes_status(status)
    CLASSES_STATUS.fetch(status, CLASSES_STATUS["nao_iniciado"])
  end

  def pilula_status(projeto)
    tag.span(projeto.rotulo_status,
      class: "inline-flex items-center whitespace-nowrap rounded-md border px-2.5 py-1 text-xs font-semibold #{classes_status(projeto.status)}")
  end

  def campos_detalhe(projeto)
    [
      [ "Professor/Cliente", projeto.professor_cliente ],
      [ "Aluno solicitante", projeto.aluno_solicitante ],
      [ "Dev(s)", projeto.devs_texto ],
      [ "Curso/setor", projeto.curso_setor_solicitante ],
      [ "Finalidade", projeto.rotulo_finalidade ],
      [ "Orientador", projeto.orientador ]
    ]
  end
end
