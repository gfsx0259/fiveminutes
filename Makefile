.PHONY: up local deploy-stage traefik infra kratos api dummy dashboard ps

include local/bind-addr.mk
.DEFAULT_GOAL := up

# Stage: certificates are already on disk, dnsmasq is not started.
# Laptop: `make local` starts dnsmasq, which answers the apexes. /etc/hosts is not required.
up: traefik infra kratos api dummy dashboard

traefik:
	$(MAKE) -C local/traefik certs
	$(MAKE) -C local/traefik up

infra:
	$(MAKE) -C local/infra up

kratos:
	$(MAKE) -C apps/kratos up

api:
	$(MAKE) -C apps/api up

dummy:
	$(MAKE) -C apps/dummy start

dashboard:
	$(MAKE) -C apps/dashboard up

# Laptop: dnsmasq for the apexes, then the same services.
local:
	$(MAKE) -C local/traefik local
	$(MAKE) infra kratos api dummy dashboard

deploy-stage:
	./local/scripts/deploy-stage.sh

# Every compose project of this environment, running and stopped.
STACKS := local/traefik local/infra apps/kratos apps/api apps/dummy apps/dashboard

ps:
	@for dir in $(STACKS); do \
		echo; \
		echo "== $$dir =="; \
		( cd $$dir && docker compose \
			-f compose.yaml \
			$$(test -f compose.local.yaml && echo -f compose.local.yaml) \
			ps -a ); \
	done
