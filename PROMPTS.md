1 промт 21.02.2026 17:44
Напиши подробный гайд для выполнения этого задания, не добавляй ничего лишнего и иди четко по заданию.
Опиши что нужно установить для выполнения задания
Код будет писаться в Visual Studio Code какие зависимости необходимо установить для комфортной работы
Используй текущий технологический стек
Backend: PHP 8.x + Laravel

Frontend: HTML/CSS/JS (плюсом Vue 3)
БД: MySQL/MariaDB или PostgreSQL
Интеграции: REST API + Webhooks, базово Bitrix24 API
Инструменты: Git, базово Docker Compose, Linux/SSH
Плюсом: Redis / очереди, тесты (хотя бы базовые), нормальные логи/README

Тестовое задание: Веб-сервис “Заявки в ремонтную службу”
Важно: с самого начала проекта создайте файл PROMPTS.md и фиксируйте туда каждый ваш запрос к AI с полным содержанием, датой и временем. Это один из ключевых файлов проверки.
Что нужно сделать
Соберите небольшое веб-приложение для приёма и обработки заявок в ремонтную службу.

Сдача: ссылка на Git-репозиторий (GitHub/GitLab), скриншоты трёх страниц, ссылка на деплой (по желанию).

Важно: проект должен запускаться локально. Покупать VPS/сервер не нужно.

Функционал (обязательный минимум)
Роли (упрощённо): диспетчер и мастер.

Авторизацию можно сделать простой: выбор пользователя на странице или логин по имени/паролю (сиды в БД).

Заявка (Request) должна иметь поля:

`clientName` (обязательно)
`phone` (обязательно)
`address` (обязательно)
`problemText` (обязательно)
`status` (одно из): `new | assigned | in_progress | done | canceled`
`assignedTo` (мастер, может быть пустым)
`createdAt`, `updatedAt`
Страницы/экраны (обязательные)
1) Создание заявки

Форма создания заявки (клиент/телефон/адрес/описание). После создания заявка имеет статус `new`.

2) Панель диспетчера

список заявок
фильтр по статусу
назначить мастера (статус `assigned`)
отменить заявку (статус `canceled`)
3) Панель мастера

список заявок, назначенных на текущего мастера
действие “Взять в работу” (перевод `assigned → in_progress`)
действие “Завершить” (перевод `in_progress → done`)
Обязательное условие (проверка “гонки”)
Действие “Взять в работу” должно быть безопасным при параллельных запросах: если два запроса пришли одновременно, заявка не должна “сломаться”.

Корректное поведение: один запрос успешен, второй получает отказ (например, `409 Conflict`) или понятный ответ, что заявка уже взята.

Опишите в README, как это проверить (два терминала с curl или небольшой скрипт).

Требования к запуску
Вариант A (предпочтительно): Docker Compose

`docker compose up`
приложение доступно по `http://localhost:...`
Вариант B (без Docker): чёткая инструкция в README (composer install / migrate / seed / serve).

База данных: можно SQLite или MySQL/Postgres.

Что должно быть в репозитории
Исходники приложения
Миграции БД
Сиды (минимум: 1 диспетчер, 2 мастера, несколько заявок для проверки)
README.md: как запустить проект, тестовые пользователи, как проверить “гонку”
DECISIONS.md (5–7 пунктов): ключевые решения
Минимум 2 автотеста
PROMPTS.md (обязательно)
Использование AI
Можно использовать любую AI, но результат должен быть понятен вам самим.

Плюсами будут (не обязательно)
история действий по заявке (audit log / events)
нормальные сообщения об ошибках в UI
аккуратная структура проекта (слои, сервисы)
небольшой скрипт `race_test.sh` для проверки параллельного take
размещение на сервере (деплой)

2 промт 21.02.2026 18:04
опиши максимально подробно что и как установить на компьютер и как запустить проект, по пунктам и подробно

3 промт 21.02.2026 18:35
распиши подробнее все пункты начиная с пункта 9

4 промт 21.02.2026 19:17
PS C:\Users\Admin\Desktop\laraveltest\repair-service> npm run build
> build
> vite build
failed to load config from C:\Users\Admin\Desktop\laraveltest\repair-service\vite.config.js
error during build:
Error [ERR_MODULE_NOT_FOUND]: Cannot find package '@vitejs/plugin-vue' imported from C:\Users\Admin\Desktop\laraveltest\repair-service\node_modules\.vite-temp\vite.config.js.timestamp-1771714909404-254ff2a2a5aba8.mjs
    at Object.getPackageJSONURL (node:internal/modules/package_json_reader:301:9)
    at packageResolve (node:internal/modules/esm/resolve:769:81)
    at moduleResolve (node:internal/modules/esm/resolve:860:18)
    at defaultResolve (node:internal/modules/esm/resolve:992:11)
    at #cachedDefaultResolve (node:internal/modules/esm/loader:719:20)
    at #resolveAndMaybeBlockOnLoaderThread (node:internal/modules/esm/loader:736:38)
    at ModuleLoader.resolveSync (node:internal/modules/esm/loader:765:52)
    at #resolve (node:internal/modules/esm/loader:701:17)
    at ModuleLoader.getOrCreateModuleJob (node:internal/modules/esm/loader:621:35)
    at ModuleJob.syncLink (node:internal/modules/esm/module_job:160:33)
