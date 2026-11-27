.PHONY: up down dev check test bench shell logs

up: ## Build and start the stack
	docker compose up -d --build

down: ## Stop the stack and delete its volumes
	docker compose down -v

dev: ## Start the stack with the source tree bind-mounted
	docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d

check: ## Coding standard, static analysis, layer rules and tests
	docker compose exec app composer check

test: ## Tests only
	docker compose exec app composer test

bench: ## Latency benchmark against the running stack, written to docs/benchmark.md
	docker compose exec app php artisan search:benchmark --http=http://nginx --iterations=500 --warmup=50 --output=storage/benchmark.md
	docker compose cp app:/var/www/html/storage/benchmark.md docs/benchmark.md

shell: ## Shell in the app container
	docker compose exec app sh

logs: ## Follow application logs
	docker compose logs -f init app queue
