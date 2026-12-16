.PHONY: up deploy-stage
.DEFAULT_GOAL := up

up:
	$(MAKE) -C local/traefik up
	$(MAKE) -C local/infra up
	$(MAKE) -C local/kratos up
	$(MAKE) -C local/api up
	$(MAKE) -C local/dummy start
	$(MAKE) -C local/dashboard up

deploy-stage:
	./local/scripts/deploy-stage.sh
