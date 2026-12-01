.PHONY: up test report
.DEFAULT_GOAL := test

up:
	npm install
	npx playwright install chromium

# Needs the local stand up with `make -C ../traefik local`, which serves *.e2e.io.
test:
	npx playwright test

report:
	npx playwright show-report report
