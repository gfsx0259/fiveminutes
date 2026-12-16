.PHONY: up wipe-pipeline
.DEFAULT_GOAL := up

USER_ID := $(shell if [ "$$(id -u)" = 0 ]; then echo 1000; else id -u; fi)
GROUP_ID := $(shell if [ "$$(id -g)" = 0 ]; then echo 1000; else id -g; fi)

# Clears leads/orders/offers/settlements for one org (default chase.io). Requires confirm.
# Also truncates tracking-dummy leads when that container is up.
wipe-pipeline:
	docker compose exec -T api php yii dev:wipe-pipeline --apex=$(or $(APEX),chase.io) --confirm
	-docker exec -i tracking-dummy-pgtracking-1 \
		psql -U tracking -d tracking -c 'TRUNCATE TABLE leads RESTART IDENTITY'

APP := ../../apps/api

up:
	test -f $(APP)/.env || cp $(APP)/.env.example $(APP)/.env
	docker network inspect dev-leadmarket-network >/dev/null 2>&1 || docker network create dev-leadmarket-network
	if [ "$$(id -u)" = 0 ]; then chown -R $(USER_ID):$(GROUP_ID) $(APP); fi
	UID=$(USER_ID) GID=$(GROUP_ID) docker compose build api
	UID=$(USER_ID) GID=$(GROUP_ID) docker compose up -d
	UID=$(USER_ID) GID=$(GROUP_ID) docker compose run --rm --no-deps --workdir /app --entrypoint composer api install --no-interaction --ignore-platform-req=ext-bcmath
	UID=$(USER_ID) GID=$(GROUP_ID) docker compose up -d
	docker compose exec -T api php yii migrate:up --no-interaction
	docker compose exec -T api php yii clickhouse:migrate
	docker compose exec -T api php yii dev:seed
