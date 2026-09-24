.PHONY: setup dev test lint

setup:
	bundle install

dev:
	bin/dev

test:
	bin/rails test

lint:
	bin/rubocop
