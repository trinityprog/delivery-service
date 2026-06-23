# Delivery Service API

Мульти-тенант REST API для управления заказами доставки (TMS SaaS) — тестовое задание Middle PHP Backend Developer. Условия задания: [test.md](test.md).

**Стек:** PHP 8.3 · Laravel 12 · PostgreSQL · Redis · Docker (`docker compose`)

---

## Как запустить

Локальный PHP/Composer не требуется — всё собирается и запускается в контейнерах.

### 1. Настроить окружение

```bash
cp .env.example .env
```

### 2. Собрать образ и запустить стек

```bash
docker compose up -d --build
```

Поднимает 6 сервисов:

| Сервис | Назначение |
|---|---|
| `app` | веб-сервер (`php artisan serve`, порт 80) |
| `migrate` | one-shot контейнер — применяет миграции и завершается |
| `queue` | обработчик очереди (`queue:work`) |
| `scheduler` | планировщик (`schedule:work`) — гоняет `CancelStaleOrdersJob` каждую минуту |
| `pgsql` | PostgreSQL 16 |
| `redis` | Redis |

Миграции применяются автоматически при старте: `app`, `queue` и `scheduler` ждут
успешного завершения `migrate` (`depends_on: service_completed_successfully`).

### 3. (Опционально) Создать тестовые данные

```bash
docker compose exec app php artisan db:seed --class=TestSeeder
```

Создаёт tenant с `api_key = "test-key-123"` (в БД хранится только хэш ключа)
и одного активного курьера.

### 4. Прогнать тесты

```bash
docker compose exec app php artisan test
```

32 теста, SQLite in-memory — не зависят от поднятого Postgres: API-эндпоинты,
тенант-изоляция, идемпотентность, автоотмена заказов, Policy-классы.

### 5. Документация API (OpenAPI)

```
http://localhost/docs/api        — интерактивная документация (Stoplight Elements)
http://localhost/docs/api.json   — сырая OpenAPI 3.1 спецификация
```

Генерируется автоматически пакетом [dedoc/scramble](https://scramble.dedoc.co/) —
статический анализ роутов, `FormRequest`-правил и Resource-классов, без ручных
аннотаций. Доступна только в `local`/`testing` окружении.

---

## Env настройки

| Переменная | Значение по умолчанию | Описание |
|---|---|---|
| `DB_CONNECTION` | `pgsql` | Драйвер БД |
| `DB_HOST` | `pgsql` | Хост PostgreSQL (имя сервиса в `compose.yaml`) |
| `DB_DATABASE` | `laravel` | Имя базы данных |
| `DB_USERNAME` | `app` | Пользователь БД |
| `DB_PASSWORD` | `secret` | Пароль БД |
| `QUEUE_CONNECTION` | `database` | Драйвер очереди |
| `REDIS_HOST` | `redis` | Хост Redis (имя сервиса в `compose.yaml`) |

Полный список переменных — в [.env.example](.env.example). Для тестов используется
отдельный [.env.testing](.env.testing) с `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` —
тесты не трогают Postgres и гоняются мгновенно.

---

## Примеры запросов

Все запросы требуют заголовок:
```
X-API-Key: <ваш_api_key>
```

### Создать заказ
```http
POST /api/orders
Content-Type: application/json
X-API-Key: test-key-123

{
  "customer_name": "Алексей Иванов",
  "phone": "+7-999-000-00-01",
  "pickup_address": "Москва, ул. Ленина, 1",
  "delivery_address": "Москва, ул. Пушкина, 10",
  "delivery_date": "2026-07-15",
  "external_id": "ORDER-001"   // опционально, для идемпотентности
}
```

**Ответ 201:**
```json
{
  "data": {
    "id": 1,
    "status": "new",
    "customer_name": "Алексей Иванов",
    ...
  }
}
```

### Список заказов
```http
GET /api/orders?status=new&delivery_date=2026-07-15
X-API-Key: test-key-123
```

**Ответ 200:**
```json
{
  "data": [...],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 5
  }
}
```

### Получить заказ
```http
GET /api/orders/1
X-API-Key: test-key-123
```

**Ответ 200** — данные заказа + курьер (если назначен) + история статусов.

### Назначить курьера
```http
POST /api/orders/1/assign
Content-Type: application/json
X-API-Key: test-key-123

{
  "courier_id": 1
}
```

**Ответ 200** — заказ со статусом `assigned`.

### Изменить статус
```http
POST /api/orders/1/status
Content-Type: application/json
X-API-Key: test-key-123

{
  "status": "delivering",
  "meta": {"note": "в пути"}   // опционально
}
```

**Допустимые переходы статусов:**

| Из | В |
|----|---|
| `new` | `assigned`, `cancelled` |
| `assigned` | `delivering`, `cancelled` |
| `delivering` | `delivered`, `cancelled` |
| `delivered` | — |
| `cancelled` | — |

Готовая [Postman-коллекция](postman_collection.json) со всеми эндпоинтами,
включая негативные сценарии (401, 422, 404) и сквозной flow (создание →
назначение → доставка) с автоматическими проверками.

---

## Архитектурные решения

### Слоистая архитектура

```
HTTP Request
    └── Middleware (throttle → ResolveTenant → throttle:tenant-api)
        └── Controller               — тонкий, только routing
            └── FormRequest          — валидация входящих данных
                └── Service          — бизнес-логика, транзакции, Policy-проверки
                    ├── Repository   — доступ к данным (Eloquent, всегда с tenant_id)
                    ├── Policy       — явная верификация владения (defense in depth)
                    └── DTO          — typed value objects между слоями
```

### Мульти-тенантность

- Каждый запрос содержит `X-API-Key` — middleware `ResolveTenant` находит тенанта по хэшу ключа и кладёт его в `$request->attributes`.
- Все запросы к данным принудительно фильтруются по `tenant_id` на уровне репозиториев.
- **Двойная проверка владения:** репозиторий фильтрует по `tenant_id` в SQL, а `OrderPolicy`/`CourierPolicy` повторно проверяют принадлежность тенанту уже на уровне сервиса — независимый второй барьер, который продолжит защищать данные, даже если фильтр в репозитории случайно сломают будущим рефакторингом. При нарушении — `404`, а не `403`, чтобы не раскрывать существование чужих записей.
- Никакой логики "угадывания" тенанта — только явная привязка через ключ.

### Безопасность API-ключей

- `api_key` никогда не хранится в открытом виде — в БД лежит только `api_key_hash` (SHA-256, 64 hex-символа, `UNIQUE`-индекс).
- Ключ — высокоэнтропийная случайная строка (`Str::random(64)`), а не пароль, поэтому быстрый детерминированный хэш безопасен и позволяет искать по индексу за O(1) (в отличие от bcrypt, который для этого не подходит).
- Плейнтекст виден один раз — в момент генерации (`Tenant::generateApiKey()`); прочитать его обратно из модели нельзя.
- **Rate limiting:** `throttle:60,1` по IP — до резолва тенанта (защита от подбора ключей), и `throttle:tenant-api` (60 req/min) по `tenant_id` — после резолва, на все API-роуты.

### Идемпотентность

- `POST /orders` с `external_id` → повторный запрос с тем же `external_id` возвращает существующий заказ (уникальный constraint `(tenant_id, external_id)`).
- `CancelStaleOrdersJob` — перепроверяет статус внутри транзакции с `lockForUpdate`, исключая двойную отмену.

### Фоновая задача

`CancelStaleOrdersJob` запускается каждую минуту через Scheduler.
Логика: `status = new` AND `created_at < NOW() - 30 min` → `cancelled` + запись в `order_status_histories`.

### Индексы и ограничения

- `orders(tenant_id)`, `orders(status)`, `orders(delivery_date)`
- `UNIQUE(tenant_id, external_id)` на таблице `orders`
- Индексы на `assignments` и `order_status_histories` по `(tenant_id, order_id)`
