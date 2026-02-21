<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Логин — принимает email и пароль, возвращает токен
     */
    public function login(Request $request)
    {
        // Валидация входящих данных
        // Если данные не прошли — Laravel автоматически вернёт 422 с описанием ошибок
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Пытаемся авторизовать пользователя
        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Неверный email или пароль'
            ], 401);
        }

        $user = Auth::user();

        // Удаляем старые токены этого пользователя (чтобы не накапливались)
        $user->tokens()->delete();

        // Создаём новый токен
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'   => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ]
        ], 200);
    }

    /**
     * Выход — удаляет текущий токен
     */
    public function logout(Request $request)
    {
        // Удаляем только тот токен, которым пользователь сейчас авторизован
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Вы вышли из системы'
        ]);
    }

    /**
     * Получить данные текущего пользователя
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
