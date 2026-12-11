.PHONY: help build up down restart ps logs shell install permissions migrate migrate-seed migrate-status migrate-rollback seed seed-en seed-uk hook-info hook-set hook-delete app-logs lint

DOCKER_COMPOSE ?= docker-compose
EXEC ?= $(DOCKER_COMPOSE) exec emoji

.DEFAULT_GOAL := help

help: ## Show available commands
	@grep -E '^[a-zA-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

build: ## Build and start Docker containers
	$(DOCKER_COMPOSE) up -d --build

up: ## Start Docker containers
	$(DOCKER_COMPOSE) up -d

down: ## Stop and remove Docker containers
	$(DOCKER_COMPOSE) down

restart: ## Restart Docker containers
	$(DOCKER_COMPOSE) restart

ps: ## Show Docker containers status
	$(DOCKER_COMPOSE) ps

logs: ## Follow Docker container logs
	$(DOCKER_COMPOSE) logs -f

shell: ## Open shell inside PHP container
	$(EXEC) sh

install: ## Install Composer dependencies inside PHP container
	$(EXEC) composer install

permissions: ## Set 775 permissions on logs directory and log files
	mkdir -p logs/app logs/supervisor
	touch logs/app.log logs/debug.log
	chmod -R 775 logs

migrate: ## Run pending database migrations
	$(EXEC) php migrate.php up

migrate-seed: ## Run pending migrations and seed emoji_fix table
	$(EXEC) php migrate.php up --seed

migrate-status: ## Show status of all migrations
	$(EXEC) php migrate.php status

migrate-rollback: ## Rollback the last migration batch
	$(EXEC) php migrate.php rollback

seed: ## Seed or update emoji_fix table for all languages (en + uk)
	$(EXEC) php migrate.php seed

seed-en: ## Seed or update emoji_fix table from English emoji.json
	$(EXEC) php migrate.php seed --lang=en

seed-uk: ## Seed or update emoji_fix table from Ukrainian emoji_uk.json
	$(EXEC) php migrate.php seed --lang=uk

hook-info: ## Check Telegram webhook info (uses TG_TOKEN from .env)
	@sh -c 'set -a && . ./.env && set +a && curl -s "https://api.telegram.org/bot$${TG_TOKEN}/getWebhookInfo" && echo ""'

hook-set: ## Set Telegram webhook (usage: make hook-set HOOK_URL=https://example.com)
	@test -n "$(HOOK_URL)" || (echo "Usage: make hook-set HOOK_URL=https://your-domain.com" && exit 1)
	@sh -c 'set -a && . ./.env && set +a && curl -s -X POST "https://api.telegram.org/bot$${TG_TOKEN}/setWebhook" -d "url=$(HOOK_URL)" && echo ""'

hook-delete: ## Delete Telegram webhook (uses TG_TOKEN from .env)
	@sh -c 'set -a && . ./.env && set +a && curl -s "https://api.telegram.org/bot$${TG_TOKEN}/deleteWebhook" && echo ""'

app-logs: ## Tail application log files
	tail -f logs/app.log logs/debug.log

lint: ## Check PHP syntax across project files
	find app database index.php migrate.php update.php -name '*.php' -exec php -l {} +
