# Chat Server API

REST API для чат-сервера на Laravel с PostgreSQL и Redis.

## Требования

- Docker & Docker Compose
- Или: PHP 8.2, PostgreSQL 15, Redis 7

## Быстрый старт
```bash
docker-compose up -d
curl http://localhost:8080/up
```

## API Endpoints

### Создать пользователя
```bash
curl -X POST http://localhost:8080/users/add \
  -H "Content-Type: application/json" \
  -d '{"username": "alice"}'
```

### Создать чат
```bash
curl -X POST http://localhost:8080/chats/add \
  -H "Content-Type: application/json" \
  -d '{"name": "general", "users": ["1", "2"]}'
```

### Отправить сообщение
```bash
curl -X POST http://localhost:8080/messages/add \
  -H "Content-Type: application/json" \
  -d '{"chat": "1", "author": "1", "type": "text", "content": "Hello"}'
```

### Получить чаты пользователя
```bash
curl -X POST http://localhost:8080/chats/get \
  -H "Content-Type: application/json" \
  -d '{"user": "1"}'
```

### Получить сообщения чата
```bash
curl -X POST http://localhost:8080/messages/get \
  -H "Content-Type: application/json" \
  -d '{"chat": "1"}'
```

## Тесты
```bash
docker-compose exec app php artisan test
```

Покрытие: >70%

## Структура

- Laravel 11 + PHP 8.2
- PostgreSQL 15
- Redis 7 (кэширование)
- Docker Compose

Изображения хранятся в `uploads/год/месяц/день/uuid.ext`

## Makefile команды
```bash
make up      # Запустить контейнеры
make down    # Остановить
make test    # Запустить тесты
make logs    # Посмотреть логи
```

## Разработка
```bash
# Миграции
docker-compose exec app php artisan migrate

# Очистка кэша
docker-compose exec app php artisan cache:clear

# Логи
docker-compose logs -f app
```
