.PHONY: setup up down restart shell artisan composer npm vite test pint build logs

# First-time setup: build, install deps, configure Laravel, run migrations
setup:
	docker compose up -d --build
	docker compose exec app composer install
	docker compose exec app npm install
	docker compose exec app php artisan key:generate --no-interaction
	docker compose exec app php artisan migrate --no-interaction
	docker compose exec app npm run build
	@echo ""
	@echo "Setup complete! Visit http://localhost"

# Start containers
up:
	docker compose up -d

# Stop containers
down:
	docker compose down

# Restart containers
restart:
	docker compose restart

# Bash into app container
shell:
	docker compose exec app bash

# Run artisan commands: make artisan cmd="migrate:status"
artisan:
	docker compose exec app php artisan $(cmd)

# Run composer commands: make composer cmd="require laravel/sanctum"
composer:
	docker compose exec app composer $(cmd)

# Run npm commands: make npm cmd="install vue"
npm:
	docker compose exec app npm $(cmd)

# Start Vite HMR dev server
vite:
	docker compose exec app npm run dev

# Run tests
test:
	docker compose exec app php artisan test --compact

# Run Pint code formatter
pint:
	docker compose exec app vendor/bin/pint --dirty --format agent

# Build frontend assets
build:
	docker compose exec app npm run build

# View container logs
logs:
	docker compose logs -f
