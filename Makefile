# ===================================================
# ATLTechCallCenterAPI Development Makefile
# ===================================================

.DEFAULT_GOAL := help
.PHONY: help build verify up down restart logs shell composer test stan analyse cs-fix audit clean test-integration logs-relay relay-once

# Colors
BLUE=$(shell tput setaf 4)
GREEN=$(shell tput setaf 2)
YELLOW=$(shell tput setaf 3)
RED=$(shell tput setaf 1)
NC=$(shell tput sgr0)

## Display this help message
help:
	@echo "$(BLUE)ATLTechCallCenterAPI Available commands:$(NC)"
	@awk '/^[a-zA-Z0-9_-]+:/ { \
		helpMessage = match(lastLine, /^## (.*)/); \
		if (helpMessage) { \
			helpCommand = substr($$1, 0, index($$1, ":")-1); \
			helpMessage = substr(lastLine, RSTART + 3, RLENGTH); \
			printf "  $(GREEN)%-20s$(NC) %s\n", helpCommand, helpMessage; \
		} \
	} \
	{ lastLine = $$0 }' $(MAKEFILE_LIST)


## Build Docker images
build:
	@echo "$(BLUE)Building Docker images...$(NC)"
	docker compose build

## Verify the stack (build + test)
verify: build test
	@echo "$(GREEN)Verify passed$(NC)"

## Start development environment (runs verify first)
up: verify
	@echo "$(BLUE)Starting development environment...$(NC)"
	docker compose up -d --build nginx pgsql php redis rabbitmq relay --force-recreate
	@echo "$(GREEN)Environment started$(NC)"
	@echo "$(YELLOW)Application: http://localhost:8000$(NC)"
	@echo "$(YELLOW)PostgreSQL: localhost:6432$(NC)"
	@echo "$(YELLOW)Redis: localhost:8002$(NC)"

## Stop all containers
down:
	@echo "$(BLUE)Stopping containers...$(NC)"
	docker compose down
	@echo "$(GREEN)Containers stopped$(NC)"

## Restart containers
restart: down up

## Show container logs
logs:
	docker compose logs -f

## Show specific service logs
logs-php:
	docker compose logs -f php

logs-nginx:
	docker compose logs -f nginx

logs-pgsql:
	docker compose logs -f pgsql

logs-redis:
	docker compose logs -f redis

## Access application shell
shell:
	docker compose exec php /bin/bash

## Access database shell
db-shell:
	docker compose exec pgsql psql -U atltechcallcenterapi_user -d atltechcallcenterapi_db

## Run composer commands
composer:
	docker compose run --rm composer $(filter-out $@,$(MAKECMDGOALS))

## Install composer dependencies
composer-install:
	docker compose run --rm composer install

## Update composer dependencies
composer-update:
	docker compose run --rm composer update

## Run PHP tests
test:
	docker build --target test -f server/php/Dockerfile -t atl_tech-php-test:local .
	docker run --rm \
		-e DB_CONNECTION=sqlite \
		-e DB_DATABASE=:memory: \
		atl_tech-php-test:local \
		vendor/bin/phpunit --configuration phpunit.xml

## Docker-first verification gate: build the `test` stage, which runs the
## full sqlite-backed unit/feature suite at build time and fails the build on
## any failure. This is the one command that proves "builds and tests pass
## in Docker" — never trust a host run as verification (CLAUDE.md decision 2).
verify:
	docker build --target test -f server/php/Dockerfile -t atl_tech-php-test:local .

## Real-Postgres integration tests (e.g. the outbox FOR UPDATE SKIP LOCKED
## concurrency proof, which sqlite cannot exercise). Requires `make up` first.
test-integration:
	docker-compose run --rm \
		-e DB_CONNECTION=pgsql \
		-e DB_HOST=pgsql \
		-e DB_PORT=5432 \
		phpunit --configuration phpunit.xml --testsuite=Feature \
		--filter=OutboxRepositoryPostgresConcurrencyTest

## Tail the outbox relay worker's logs
logs-relay:
	docker-compose logs -f relay

## Run a single outbox relay pass and exit (useful for manual draining)
relay-once:
	docker-compose run --rm relay php artisan outbox:relay --once

## Run Laravel Pint (PHP CS Fixer)
cs-fix:
	docker compose exec php ./vendor/bin/pint

## Run PHPStan analysis
analyse:
	docker compose exec php ./vendor/bin/phpstan analyse --memory-limit=2G

## Run PHPStan analysis (alias)
stan: analyse

## Audit dependencies (composer + npm)
audit:
	docker compose exec php composer audit
	docker compose exec php npm audit --prefix /var/www/html/be

## Laravel specific commands
artisan:
	docker compose run --rm artisan $(filter-out $@,$(MAKECMDGOALS))

## Clear Laravel caches
cache-clear:
	docker compose run --rm artisan cache:clear
	docker compose run --rm artisan config:clear
	docker compose run --rm artisan route:clear
	docker compose run --rm artisan view:clear

## Run Laravel migrations
migrate:
	docker compose run --rm artisan migrate

## Seed database
seed:
	docker compose run --rm artisan db:seed

## Fresh migration with seeding
fresh:
	docker compose run --rm artisan migrate:fresh --seed

## Generate Swagger documentation
swagger:
	@echo "$(BLUE)Generating Swagger documentation from @OA\* annotations...$(NC)"
	docker compose run --rm artisan l5-swagger:generate --no-interaction
	@echo "$(GREEN)Swagger documentation generated successfully!$(NC)"
	@echo "$(YELLOW)OpenAPI JSON: http://localhost:8000/docs$(NC)"
	@echo "$(YELLOW)Swagger UI: http://localhost:8000/api/documentation/list$(NC)"

## Run all quality checks
quality: cs-fix analyse test
	@echo "$(GREEN)All quality checks passed$(NC)"

## Setup development environment
setup:
	@echo "$(BLUE)Setting up development environment...$(NC)"
	make build
	make up
	make composer-install
	make migrate
	make seed
	@echo "$(GREEN)Development environment ready!$(NC)"

## Clean up Docker resources
clean:
	@echo "$(BLUE)Cleaning up Docker resources...$(NC)"
	docker compose down -v --remove-orphans
	docker system prune -f
	@echo "$(GREEN)Cleanup completed$(NC)"

## Show container status
status:
	docker compose ps

## Monitor container resources
monitor:
	docker stats

## Backup database
backup-db:
	@echo "$(BLUE)Creating database backup...$(NC)"
	docker compose exec pgsql pg_dump -U atltechcallcenterapi_user atltechcallcenterapi_db > backup_$(shell date +%Y%m%d_%H%M%S).sql
	@echo "$(GREEN)Database backed up$(NC)"

## Restore database
restore-db:
	@echo "$(BLUE)Restoring database...$(NC)"
	@read -p "Enter backup file path: " backup_file; \
	docker compose exec -T pgsql psql -U atltechcallcenterapi_user -d atltechcallcenterapi_db < $$backup_file
	@echo "$(GREEN)Database restored$(NC)"

# Catch-all target to handle unknown commands
%:
	@:
## Show API token
token:
	@echo "$(BLUE)Call Event API Token:$(NC)"
	@docker compose exec php php -r "require '/var/www/html/be/vendor/autoload.php'; \$$app = require_once '/var/www/html/be/bootstrap/app.php'; \$$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config('call-event.api_token') . PHP_EOL;"
	@echo "$(GREEN)Use this token in Authorization header: Bearer <token>$(NC)"
