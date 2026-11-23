# Makefile — local Docker workflow. Run `make help` for the list of targets.

SHELL := /bin/bash
.DEFAULT_GOAL := help

COMPOSE := docker compose
# Run as the host user so files written into the mounted project stay editable; -T works without a TTY (CI).
EXEC := $(COMPOSE) exec -T -u $(shell id -u):$(shell id -g) app

.PHONY: help env up down logs sh migrate seed test stan cs fix check smoke

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-8s\033[0m %s\n", $$1, $$2}'

env: ## Create .env from .env.example (skipped if present)
	@test -f .env || cp .env.example .env

up: env ## Build and start containers, install dependencies, migrate and seed the demo user
	$(COMPOSE) up -d --build --wait
	$(EXEC) composer install --no-interaction
	@$(MAKE) --no-print-directory migrate seed
	@echo "App: http://localhost:$$(sed -n 's/^HTTP_PORT=//p' .env)"

down: ## Stop and remove containers (the database volume is kept)
	$(COMPOSE) down

logs: ## Follow the container logs
	$(COMPOSE) logs -f

sh: ## Open a shell in the app container
	$(COMPOSE) exec -u $(shell id -u):$(shell id -g) app bash

migrate: ## Apply database migrations
	$(EXEC) php bin/migrate.php

seed: ## Create the demo user, or reset it to its 2017-style password hash
	$(EXEC) php bin/seed.php

test: ## Run the PHPUnit tests
	$(EXEC) composer test

stan: ## Run PHPStan (level max, code and tests)
	$(EXEC) composer stan

cs: ## Check code style (PHP CS Fixer, dry run)
	$(EXEC) composer cs

fix: ## Fix code style (PHP CS Fixer)
	$(EXEC) composer fix

check: cs stan test ## Run all checks: code style, static analysis, tests

smoke: ## End-to-end check against the running stack (after make up)
	./bin/smoke-test.sh
