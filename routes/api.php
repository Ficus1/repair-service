<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Публичные маршруты — доступны без авторизации
|--------------------------------------------------------------------------
*/

// Авторизация
Route::post('/login', [AuthController::class, 'login']);

// Создание заявки — клиент не авторизован
Route::post('/requests', [RequestController::class, 'store']);


/*
|--------------------------------------------------------------------------
| Защищённые маршруты — требуют токен в заголовке:
| Authorization: Bearer ВАШ_ТОКЕН
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // Данные текущего пользователя
    Route::get('/me', [AuthController::class, 'me']);

    // Выход
    Route::post('/logout', [AuthController::class, 'logout']);

    // Список пользователей (диспетчеру нужен для выбора мастера)
    Route::get('/users', [UserController::class, 'index']);


    // --- Маршруты диспетчера ---

    // Список всех заявок (с фильтром: GET /api/requests?status=new)
    Route::get('/requests', [RequestController::class, 'index']);

    // Назначить мастера
    Route::put('/requests/{id}/assign', [RequestController::class, 'assign']);

    // Отменить заявку
    Route::put('/requests/{id}/cancel', [RequestController::class, 'cancel']);


    // --- Маршруты мастера ---

    // Мои заявки
    Route::get('/my-requests', [RequestController::class, 'myRequests']);

    // Взять в работу
    Route::put('/requests/{id}/take', [RequestController::class, 'take']);

    // Завершить
    Route::put('/requests/{id}/done', [RequestController::class, 'done']);


    // --- Бонус: история действий ---

    // История по конкретной заявке
    Route::get('/requests/{id}/logs', [RequestController::class, 'logs']);

});
