.PHONY: up local certs
.DEFAULT_GOAL := local

NETWORK := dev-leadmarket-network
APEXES := rider.io chase.io marshall.io e2e.io
MKCERT ?= mkcert
COMPOSE_LOCAL := docker compose -f compose.yaml -f compose.local.yaml

# Stage, a machine of its own: the certificates are copied to cert/ by local/scripts/deploy-stage.sh.
up:
	docker network inspect $(NETWORK) >/dev/null 2>&1 || docker network create $(NETWORK)
	$(foreach apex,$(APEXES),test -f cert/_wildcard.$(apex).pem && test -f cert/_wildcard.$(apex)-key.pem;)
	docker compose up -d

# This developer machine: own proxy and wildcard DNS. Lead Market keeps its proxy in meta,
# only one of them can hold ports 80 and 443, so stop the other one first.
local: certs
	docker network inspect $(NETWORK) >/dev/null 2>&1 || docker network create $(NETWORK)
	@busy=$$(docker ps --filter publish=443 --filter publish=80 --format '{{.Names}}' | grep -v '^rider-edge-' || true); \
	if [ -n "$$busy" ]; then \
		echo "Ports 80 and 443 are held by: $$busy"; \
		echo "Stop it first, for the Lead Market proxy: docker compose -f <meta>/compose.yaml stop leadmarket-proxy rider-dns"; \
		exit 1; \
	fi
	@if ss -lnu 2>/dev/null | grep -q '127.0.0.1:53 ' && ! docker ps --format '{{.Names}}' | grep -q '^rider-edge-dns-'; then \
		echo "Another DNS already listens on 127.0.0.1:53. Stop it first, for the old one in meta: docker compose -f <meta>/compose.yaml stop rider-dns"; \
		exit 1; \
	fi
	$(COMPOSE_LOCAL) up -d --build

# One wildcard per apex, signed by the mkcert CA that this machine already trusts.
certs:
	@mkdir -p cert
	@for apex in $(APEXES); do \
		if [ ! -f cert/_wildcard.$$apex.pem ]; then \
			echo "Issuing *.$$apex"; \
			$(MKCERT) -cert-file cert/_wildcard.$$apex.pem -key-file cert/_wildcard.$$apex-key.pem "*.$$apex" $$apex; \
		fi; \
	done
