.PHONY: install start test lint
.DEFAULT_GOAL := install

# `make` instala as dependências
install:
	bundle install

# `make start` sobe o sistema (Rails + Tailwind em watch) em http://localhost:3000
start:
	bin/dev

test:
	bin/rails test

lint:
	bin/rubocop
