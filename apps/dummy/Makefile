.DEFAULT_GOAL := start

# Current user ID and group ID.
export UID=$(shell id -u)
export GID=$(shell id -g)

start: env up composer

env:
	@if [ ! -f .env ]; then cp .env.example .env; fi

up:
	docker compose up -d --build --remove-orphans

composer:
	docker compose run --rm --no-deps -e XDEBUG_MODE=off -e COMPOSER_CACHE_DIR=/tmp/composer-cache --entrypoint composer tracking-dummy install
