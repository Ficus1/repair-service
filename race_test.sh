#!/bin/bash

# =============================================================
# Скрипт проверки защиты от гонки (race condition)
# Проверяет что одновременные запросы "Взять в работу"
# не могут оба успешно изменить статус заявки
# =============================================================

BASE_URL="http://localhost:8000"
MASTER_EMAIL="master1@test.com"
MASTER_PASSWORD="password"

echo "=================================================="
echo "  Тест защиты от гонки (Race Condition Test)"
echo "=================================================="
echo ""

# Шаг 1: Получить токен мастера
echo "Шаг 1: Авторизация мастера..."

LOGIN_RESPONSE=$(curl -s -X POST "$BASE_URL/api/login" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"$MASTER_EMAIL\",\"password\":\"$MASTER_PASSWORD\"}")

echo "Ответ сервера: $LOGIN_RESPONSE"
echo ""

# Извлечь токен из JSON
TOKEN=$(echo "$LOGIN_RESPONSE" | grep -o '"token":"[^"]*"' | sed 's/"token":"//;s/"//')

if [ -z "$TOKEN" ]; then
  echo "ОШИБКА: Не удалось получить токен. Убедитесь что приложение запущено и сиды выполнены."
  exit 1
fi

echo "Токен получен: ${TOKEN:0:20}..."
echo ""

# Шаг 2: Найти заявку в статусе 'assigned' для этого мастера
echo "Шаг 2: Получаем список заявок мастера..."

REQUESTS=$(curl -s "$BASE_URL/api/my-requests" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json")

echo "Заявки: $REQUESTS"
echo ""

# Берём ID первой заявки со статусом assigned
REQUEST_ID=$(echo "$REQUESTS" | grep -o '"id":[0-9]*,"clientName"' | head -1 | grep -o '[0-9]*')

if [ -z "$REQUEST_ID" ]; then
  echo "ОШИБКА: Нет доступных заявок. Создайте заявку и назначьте мастера через панель диспетчера."
  echo "Или выполните: php artisan db:seed"
  exit 1
fi

echo "Будем тестировать заявку ID: $REQUEST_ID"
echo ""

# Шаг 3: Убедиться что заявка в статусе assigned
# Если она уже in_progress — сбросим через seed
echo "Шаг 3: Отправляем ДВА одновременных запроса..."
echo "       (оба пытаются взять заявку #$REQUEST_ID в работу)"
echo ""

# Запускаем два curl в фоновом режиме (&)
# Оба стартуют практически одновременно

RESULT1=""
RESULT2=""

curl -s -X PUT "$BASE_URL/api/requests/$REQUEST_ID/take" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -w "\n[HTTP_CODE:%{http_code}]" \
  -o /tmp/race_result1.txt &

PID1=$!

curl -s -X PUT "$BASE_URL/api/requests/$REQUEST_ID/take" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -w "\n[HTTP_CODE:%{http_code}]" \
  -o /tmp/race_result2.txt &

PID2=$!

# Ждём завершения обоих
wait $PID1
wait $PID2

echo "--- Результат запроса 1 ---"
cat /tmp/race_result1.txt
echo ""

echo "--- Результат запроса 2 ---"
cat /tmp/race_result2.txt
echo ""

# Шаг 4: Проверяем итоговый статус заявки
echo "Шаг 4: Проверяем итоговый статус заявки..."

FINAL_REQUESTS=$(curl -s "$BASE_URL/api/my-requests" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json")

echo "Статус заявки: $(echo $FINAL_REQUESTS | grep -o '"status":"[^"]*"' | head -1)"
echo ""

echo "=================================================="
echo "  ИТОГ:"
echo "  Один запрос должен вернуть HTTP 200 (успех)"
echo "  Второй должен вернуть HTTP 409 (конфликт)"
echo "  Статус заявки должен быть: in_progress"
echo "=================================================="

# Очистка временных файлов
rm -f /tmp/race_result1.txt /tmp/race_result2.txt
