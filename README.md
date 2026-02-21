# 🔧 Repair Service — Веб-сервис "Заявки в ремонтную службу"

Веб-приложение для приёма и обработки заявок в ремонтную службу.
Роли: диспетчер и мастер.

---

## Стек технологий

| Компонент | Технология | Версия |
|---|---|---|
| Backend | PHP | 8.5.1 |
| Backend фреймворк | Laravel | 12.52.0 |
| Авторизация | Laravel Sanctum | 4.3.1 |
| Frontend фреймворк | Vue | 3.5.28 |
| Сборщик | Vite | 7.3.1 |
| Vue плагин для Vite | @vitejs/plugin-vue | 6.0.4 |
| Маршрутизация | Vue Router | 4.6.4 |
| Управление состоянием | Pinia | 3.0.4 |
| HTTP клиент | Axios | 1.13.5 |
| CSS фреймворк | Tailwind CSS | 4.2.0 |
| База данных | MySQL | 8.0 |
| Кэш / Очереди | Redis | 7 |
| Менеджер PHP пакетов | Composer | 2.9.5 |
| Менеджер Node пакетов | npm | 11.8.0 |
| Node.js | Node.js | 24.13.1 |
| Запуск | Docker Compose | — |

---

## Быстрый старт (Docker)

### Требования

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Git](https://git-scm.com/)

### Запуск

```bash
# 1. Клонировать репозиторий
git clone https://github.com/ВашЛогин/repair-service.git
cd repair-service

# 2. Скопировать файл настроек
cp .env.example .env

# 3. Запустить (первый раз занимает 3–5 минут — скачиваются образы)
docker compose up --build
```

После запуска приложение доступно по адресу: **http://localhost:8000**

Миграции и тестовые данные применяются **автоматически** при старте.

### Остановка

```bash
docker compose down
```

### Сброс базы данных

```bash
docker compose exec app php artisan migrate:fresh --seed
```

---

## Запуск без Docker

### Требования

- PHP 8.5.x с расширениями: `pdo_mysql`, `mbstring`, `zip`, `curl`, `openssl`
- Composer 2.9.x
- Node.js 24.x
- npm 11.x
- MySQL 8.0

### Шаги

```bash
# 1. Установить PHP зависимости
composer install

# 2. Скопировать и настроить .env
cp .env.example .env
# Открыть .env и указать: DB_HOST=127.0.0.1, DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 3. Сгенерировать ключ приложения
php artisan key:generate

# 4. Создать таблицы в БД
php artisan migrate

# 5. Заполнить тестовыми данными
php artisan db:seed

# 6. Установить Node зависимости и собрать фронтенд
npm install
npm run build

# 7. Запустить сервер
php artisan serve
```

Приложение: **http://localhost:8000**

---

## Тестовые пользователи

| Роль | Email | Пароль |
|---|---|---|
| Диспетчер | dispatcher@test.com | password |
| Мастер 1 | master1@test.com | password |
| Мастер 2 | master2@test.com | password |

---

## Страницы приложения

| URL | Описание |
|---|---|
| /login | Страница входа |
| /create | Публичная форма создания заявки (без входа) |
| /dispatcher | Панель диспетчера — список, назначение, отмена |
| /master | Панель мастера — мои заявки, взять, завершить |

---

## API Endpoints

| Метод | URL | Авторизация | Описание |
|---|---|---|---|
| POST | /api/login | Нет | Войти, получить токен |
| POST | /api/logout | Токен | Выйти |
| GET | /api/me | Токен | Данные текущего пользователя |
| POST | /api/requests | Нет | Создать заявку |
| GET | /api/requests?status=new | Токен | Список заявок (диспетчер) |
| PUT | /api/requests/{id}/assign | Токен | Назначить мастера |
| PUT | /api/requests/{id}/cancel | Токен | Отменить заявку |
| GET | /api/my-requests | Токен | Мои заявки (мастер) |
| PUT | /api/requests/{id}/take | Токен | Взять в работу (защита от гонки) |
| PUT | /api/requests/{id}/done | Токен | Завершить заявку |
| GET | /api/requests/{id}/logs | Токен | История действий по заявке |
| GET | /api/users?role=master | Токен | Список мастеров |

---

## Проверка защиты от гонки (Race Condition)

Действие «Взять в работу» защищено от параллельных запросов с помощью
атомарного SQL UPDATE с условием `WHERE status = 'assigned'`.

Если два запроса придут одновременно — только один изменит строку в БД.
Второй получит `408 rows = 0` и вернёт клиенту `409 Conflict`.

### Способ 1: автоматический скрипт

```bash
chmod +x race_test.sh
./race_test.sh
```

На Windows запускать через Git Bash:

```bash
bash race_test.sh
```

### Способ 2: вручную через два терминала

**Шаг 1** — получить токен мастера:

```bash
curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"master1@test.com","password":"password"}'
```

Скопировать значение поля `token` из ответа.

**Шаг 2** — одновременно выполнить в двух терминалах (запустить быстро в обоих):

```bash
curl -s -X PUT http://localhost:8000/api/requests/2/take \
  -H "Authorization: Bearer ВАШ_ТОКЕН" \
  -H "Accept: application/json"
```

### Ожидаемый результат

```
Терминал 1: {"message":"Заявка взята в работу"}               — HTTP 200
Терминал 2: {"message":"Заявка уже взята в работу или вам недоступна"} — HTTP 409
```

---

## Запуск тестов

```bash
# В Docker:
docker compose exec app php artisan test

# Без Docker:
php artisan test
```

Ожидаемый результат:

```
PASS  Tests\Feature\RequestTest
✓ anyone can create request
✓ request creation fails without required fields
✓ dispatcher can list all requests
✓ dispatcher can assign master
✓ master cannot list all requests
✓ master sees only own requests
✓ concurrent take prevents race condition
✓ full request lifecycle

Tests: 8 passed
```

---

## Структура проекта

```
repair-service/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php
│   │   ├── RequestController.php
│   │   └── UserController.php
│   └── Models/
│       ├── User.php
│       ├── ServiceRequest.php
│       └── RequestLog.php
├── database/
│   ├── factories/
│   │   ├── UserFactory.php
│   │   └── ServiceRequestFactory.php
│   ├── migrations/
│   └── seeders/
│       └── DatabaseSeeder.php
├── resources/js/
│   ├── app.js
│   ├── App.vue
│   ├── views/
│   │   ├── LoginView.vue
│   │   ├── CreateRequestView.vue
│   │   ├── DispatcherView.vue
│   │   └── MasterView.vue
│   ├── store/
│   │   └── auth.js
│   ├── router/
│   │   └── index.js
│   ├── api/
│   │   ├── requests.js
│   │   └── users.js
│   └── components/
│       └── Navbar.vue
├── routes/
│   ├── api.php
│   └── web.php
├── tests/Feature/
│   └── RequestTest.php
├── docker-compose.yml
├── Dockerfile
├── docker-entrypoint.sh
├── race_test.sh
├── README.md
├── DECISIONS.md
└── PROMPTS.md
```

---

## Логи приложения

```bash
# В Docker:
docker compose exec app tail -f storage/logs/laravel.log

# Без Docker:
tail -f storage/logs/laravel.log
```
