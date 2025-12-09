.PHONY: help up down restart logs test shell migrate fresh install

help:
	@echo "Available commands:"
	@echo "  make up        - Start containers"
	@echo "  make down      - Stop containers"
	@echo "  make restart   - Restart containers"
	@echo "  make logs      - Show logs"
	@echo "  make test      - Run tests"
	@echo "  make shell     - Enter app container"
	@echo "  make migrate   - Run migrations"
	@echo "  make fresh     - Reset database"
	@echo "  make install   - Full setup"

up:
	docker-compose up -d

down:
	docker-compose down

restart: down up

logs:
	docker-compose logs -f

test:
	docker-compose exec app php artisan test

shell:
	docker-compose exec app bash

migrate:
	docker-compose exec app php artisan migrate

fresh:
	docker-compose exec app php artisan migrate:fresh --force

cache-clear:
	docker-compose exec app php artisan cache:clear

install: up
	@sleep 10
	docker-compose exec app php artisan key:generate --force
	docker-compose exec app php artisan migrate --force
	@echo "Done! API available at http://localhost:8080"
