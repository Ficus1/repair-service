<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Получить список пользователей с фильтрацией по роли
     * GET /api/users?role=master
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Если в запросе передан параметр role — фильтруем
        if ($request->has('role')) {
            $query->where('role', $request->get('role'));
        }

        // Возвращаем только нужные поля (пароль не нужен)
        $users = $query->select('id', 'name', 'role', 'email')->get();

        return response()->json($users);
    }
}
