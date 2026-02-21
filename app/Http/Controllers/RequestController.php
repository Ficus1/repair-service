<?php

namespace App\Http\Controllers;

use App\Models\RequestLog;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    /**
     * Создание новой заявки
     * POST /api/requests
     * Доступно без авторизации (публичная форма для клиентов)
     */
    public function store(Request $request)
    {
        // Валидация — все 4 поля обязательны
        $data = $request->validate([
            'clientName'  => 'required|string|max:255',
            'phone'       => 'required|string|max:20',
            'address'     => 'required|string|max:500',
            'problemText' => 'required|string',
        ]);

        // Создаём заявку, статус всегда "new" при создании
        $serviceRequest = ServiceRequest::create(array_merge($data, [
            'status' => 'new',
        ]));

        // Пишем в лог кто создал (может быть null если неавторизован)
        RequestLog::create([
            'request_id' => $serviceRequest->id,
            'user_id'    => auth()->id(),
            'action'     => 'created',
            'payload'    => $data,
        ]);

        return response()->json($serviceRequest, 201);
    }

    /**
     * Список всех заявок с фильтрацией по статусу
     * GET /api/requests?status=new
     * Только для диспетчера
     */
    public function index(Request $request)
    {
        // Проверяем что пользователь — диспетчер
        if (!$request->user()->isDispatcher()) {
            return response()->json([
                'message' => 'Доступ запрещён. Требуется роль диспетчера.'
            ], 403);
        }

        $query = ServiceRequest::with('master'); // подгружаем данные мастера сразу

        // Если передан параметр status — фильтруем
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Сортируем: сначала новые
        $requests = $query->orderBy('created_at', 'desc')->get();

        return response()->json($requests);
    }

    /**
     * Назначить мастера на заявку
     * PUT /api/requests/{id}/assign
     * Только для диспетчера
     */
    public function assign(Request $request, int $id)
    {
        if (!$request->user()->isDispatcher()) {
            return response()->json([
                'message' => 'Доступ запрещён'
            ], 403);
        }

        $data = $request->validate([
            'masterId' => 'required|integer|exists:users,id',
            // exists:users,id — Laravel проверит что пользователь с таким id существует
        ]);

        // Находим заявку или возвращаем 404
        $serviceRequest = ServiceRequest::findOrFail($id);

        // Проверяем что заявку можно назначить (только из статуса new)
        if ($serviceRequest->status !== 'new') {
            return response()->json([
                'message' => 'Можно назначить мастера только на заявку со статусом new'
            ], 422);
        }

        // Проверяем что назначаемый пользователь — мастер, не диспетчер
        $master = User::findOrFail($data['masterId']);
        if (!$master->isMaster()) {
            return response()->json([
                'message' => 'Указанный пользователь не является мастером'
            ], 422);
        }

        $serviceRequest->update([
            'assignedTo' => $data['masterId'],
            'status'     => 'assigned',
        ]);

        // Записываем в историю
        RequestLog::create([
            'request_id' => $serviceRequest->id,
            'user_id'    => auth()->id(),
            'action'     => 'assigned',
            'payload'    => ['master_id' => $data['masterId'], 'master_name' => $master->name],
        ]);

        // Возвращаем заявку вместе с данными мастера
        return response()->json($serviceRequest->load('master'));
    }

    /**
     * Отменить заявку
     * PUT /api/requests/{id}/cancel
     * Только для диспетчера
     */
    public function cancel(Request $request, int $id)
    {
        if (!$request->user()->isDispatcher()) {
            return response()->json([
                'message' => 'Доступ запрещён'
            ], 403);
        }

        $serviceRequest = ServiceRequest::findOrFail($id);

        // Нельзя отменить уже завершённую или уже отменённую заявку
        if (in_array($serviceRequest->status, ['done', 'canceled'])) {
            return response()->json([
                'message' => 'Заявку со статусом "' . $serviceRequest->status . '" нельзя отменить'
            ], 422);
        }

        $serviceRequest->update(['status' => 'canceled']);

        RequestLog::create([
            'request_id' => $serviceRequest->id,
            'user_id'    => auth()->id(),
            'action'     => 'canceled',
        ]);

        return response()->json($serviceRequest);
    }

    /**
     * Список заявок текущего мастера
     * GET /api/my-requests
     * Только для мастера
     */
    public function myRequests(Request $request)
    {
        if (!$request->user()->isMaster()) {
            return response()->json([
                'message' => 'Доступ запрещён. Требуется роль мастера.'
            ], 403);
        }

        $requests = ServiceRequest::where('assignedTo', $request->user()->id)
            ->whereIn('status', ['assigned', 'in_progress', 'done'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($requests);
    }

    /**
     * Взять заявку в работу
     * PUT /api/requests/{id}/take
     * Только для мастера
     *
     * ЗАЩИТА ОТ ГОНКИ:
     * Используем атомарный UPDATE с условием WHERE status='assigned'.
     * MySQL выполняет это как одну операцию.
     * Если два запроса придут одновременно — только один изменит строку.
     * Второй получит $updated=0 и вернёт 409.
     */
    public function take(Request $request, int $id)
    {
        if (!$request->user()->isMaster()) {
            return response()->json([
                'message' => 'Доступ запрещён'
            ], 403);
        }

        // Ключевая строка — UPDATE выполняется атомарно на уровне БД
        // Условие: id совпадает И статус именно 'assigned' И заявка назначена именно этому мастеру
        $updatedRows = ServiceRequest::where('id', $id)
            ->where('status', 'assigned')
            ->where('assignedTo', $request->user()->id)
            ->update(['status' => 'in_progress']);

        // $updatedRows — количество изменённых строк
        // Если 0 — значит условие не выполнилось (заявка уже взята кем-то другим или недоступна)
        if ($updatedRows === 0) {
            return response()->json([
                'message' => 'Заявка уже взята в работу или вам недоступна'
            ], 409); // 409 Conflict
        }

        RequestLog::create([
            'request_id' => $id,
            'user_id'    => $request->user()->id,
            'action'     => 'taken_in_progress',
        ]);

        return response()->json([
            'message' => 'Заявка взята в работу'
        ]);
    }

    /**
     * Завершить заявку
     * PUT /api/requests/{id}/done
     * Только для мастера
     */
    public function done(Request $request, int $id)
    {
        if (!$request->user()->isMaster()) {
            return response()->json([
                'message' => 'Доступ запрещён'
            ], 403);
        }

        // Тоже атомарный UPDATE — для единообразия и надёжности
        $updatedRows = ServiceRequest::where('id', $id)
            ->where('status', 'in_progress')
            ->where('assignedTo', $request->user()->id)
            ->update(['status' => 'done']);

        if ($updatedRows === 0) {
            return response()->json([
                'message' => 'Невозможно завершить заявку. Проверьте статус.'
            ], 409);
        }

        RequestLog::create([
            'request_id' => $id,
            'user_id'    => $request->user()->id,
            'action'     => 'done',
        ]);

        return response()->json([
            'message' => 'Заявка успешно завершена'
        ]);
    }

    /**
     * Получить полную историю действий по заявке
     * GET /api/requests/{id}/logs
     * Бонусный метод (audit log)
     */
    public function logs(Request $request, int $id)
    {
        $serviceRequest = ServiceRequest::findOrFail($id);

        $logs = $serviceRequest->logs()
            ->with('user:id,name,role') // подгружаем имя пользователя
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($logs);
    }
}
