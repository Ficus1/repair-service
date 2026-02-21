<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestTest extends TestCase
{
    // RefreshDatabase — перед каждым тестом сбрасывает БД и накатывает миграции заново
    // Благодаря sqlite :memory: это происходит очень быстро
    use RefreshDatabase;

    // =========================================================
    // ТЕСТ 1: Публичное создание заявки
    // =========================================================
    public function test_anyone_can_create_request(): void
    {
        // Отправляем POST запрос без авторизации
        $response = $this->postJson('/api/requests', [
            'clientName'  => 'Тестовый Клиент',
            'phone'       => '+79001234567',
            'address'     => 'ул. Тестовая, 1',
            'problemText' => 'Тестовая проблема с трубой',
        ]);

        // Проверяем статус ответа: 201 Created
        $response->assertStatus(201);

        // Проверяем что в JSON есть нужные поля
        $response->assertJsonFragment(['status' => 'new']);
        $response->assertJsonFragment(['clientName' => 'Тестовый Клиент']);

        // Проверяем что запись появилась в БД
        $this->assertDatabaseHas('requests', [
            'clientName' => 'Тестовый Клиент',
            'status'     => 'new',
        ]);
    }

    // =========================================================
    // ТЕСТ 2: Нельзя создать заявку без обязательных полей
    // =========================================================
    public function test_request_creation_fails_without_required_fields(): void
    {
        // Отправляем пустой запрос
        $response = $this->postJson('/api/requests', []);

        // 422 Unprocessable Entity — ошибка валидации
        $response->assertStatus(422);

        // Проверяем что ошибки есть для каждого поля
        $response->assertJsonValidationErrors([
            'clientName', 'phone', 'address', 'problemText'
        ]);
    }

    // =========================================================
    // ТЕСТ 3: Диспетчер видит все заявки
    // =========================================================
    public function test_dispatcher_can_list_all_requests(): void
    {
        // Создаём диспетчера
        $dispatcher = User::factory()->dispatcher()->create();

        // Создаём 3 тестовых заявки
        ServiceRequest::factory()->count(3)->create();

        // Делаем запрос от имени диспетчера
        $response = $this->actingAs($dispatcher)->getJson('/api/requests');

        $response->assertStatus(200);

        // В ответе должен быть массив из 3 заявок
        $response->assertJsonCount(3);
    }

    // =========================================================
    // ТЕСТ 4: Диспетчер может назначить мастера
    // =========================================================
    public function test_dispatcher_can_assign_master(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $master = User::factory()->master()->create();
        $request = ServiceRequest::factory()->create(['status' => 'new']);

        $response = $this->actingAs($dispatcher)->putJson(
            "/api/requests/{$request->id}/assign",
            ['masterId' => $master->id]
        );

        $response->assertStatus(200);

        // Проверяем что в БД статус изменился
        $this->assertDatabaseHas('requests', [
            'id'         => $request->id,
            'status'     => 'assigned',
            'assignedTo' => $master->id,
        ]);
    }

    // =========================================================
    // ТЕСТ 5: Мастер не может смотреть панель диспетчера
    // =========================================================
    public function test_master_cannot_list_all_requests(): void
    {
        $master = User::factory()->master()->create();

        $response = $this->actingAs($master)->getJson('/api/requests');

        // 403 Forbidden
        $response->assertStatus(403);
    }

    // =========================================================
    // ТЕСТ 6: Мастер видит только свои заявки
    // =========================================================
    public function test_master_sees_only_own_requests(): void
    {
        $master1 = User::factory()->master()->create();
        $master2 = User::factory()->master()->create();

        // Создаём заявки для разных мастеров
        ServiceRequest::factory()->assigned($master1->id)->count(2)->create();
        ServiceRequest::factory()->assigned($master2->id)->count(3)->create();

        // Мастер1 делает запрос
        $response = $this->actingAs($master1)->getJson('/api/my-requests');

        $response->assertStatus(200);

        // Должен видеть только свои 2 заявки
        $response->assertJsonCount(2);
    }

    // =========================================================
    // ТЕСТ 7 (КЛЮЧЕВОЙ): Защита от гонки при "Взять в работу"
    // =========================================================
    public function test_concurrent_take_prevents_race_condition(): void
    {
        $master = User::factory()->master()->create();

        // Создаём заявку со статусом assigned
        $request = ServiceRequest::factory()->assigned($master->id)->create();

        // Первый запрос — должен успешно взять заявку
        $response1 = $this->actingAs($master)->putJson(
            "/api/requests/{$request->id}/take"
        );
        $response1->assertStatus(200);

        // Второй запрос — заявка уже взята, должен получить отказ
        $response2 = $this->actingAs($master)->putJson(
            "/api/requests/{$request->id}/take"
        );
        $response2->assertStatus(409);

        // Проверяем что в БД статус именно in_progress (не сломан)
        $this->assertDatabaseHas('requests', [
            'id'     => $request->id,
            'status' => 'in_progress',
        ]);
    }

    // =========================================================
    // ТЕСТ 8: Полный жизненный цикл заявки
    // =========================================================
    public function test_full_request_lifecycle(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $master = User::factory()->master()->create();

        // Шаг 1: Создание заявки
        $createResponse = $this->postJson('/api/requests', [
            'clientName'  => 'Клиент',
            'phone'       => '+79000000000',
            'address'     => 'Адрес',
            'problemText' => 'Проблема',
        ]);
        $createResponse->assertStatus(201);
        $requestId = $createResponse->json('id');

        // Шаг 2: Диспетчер назначает мастера
        $this->actingAs($dispatcher)
             ->putJson("/api/requests/{$requestId}/assign", ['masterId' => $master->id])
             ->assertStatus(200);

        // Шаг 3: Мастер берёт в работу
        $this->actingAs($master)
             ->putJson("/api/requests/{$requestId}/take")
             ->assertStatus(200);

        // Шаг 4: Мастер завершает
        $this->actingAs($master)
             ->putJson("/api/requests/{$requestId}/done")
             ->assertStatus(200);

        // Финальная проверка
        $this->assertDatabaseHas('requests', [
            'id'     => $requestId,
            'status' => 'done',
        ]);
    }
}
