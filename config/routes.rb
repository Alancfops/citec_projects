Rails.application.routes.draw do
  get "up" => "rails/health#show", as: :rails_health_check

  root "quadros#show"
  resources :quadros, only: %i[show create] do
    resources :projetos, only: %i[new create]
  end
  resources :projetos, only: %i[index show edit update] do
    resources :etapas, only: :update
  end
end
