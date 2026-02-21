<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\ServiceRequest;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Диспетчер — поиск только по email
        User::firstOrCreate(
            ['email' => 'dispatcher@test.com'],
            [
                'name' => 'Диспетчер Иван',
                'password' => bcrypt('password'),
                'role' => 'dispatcher',
            ]
        );

        // Мастер 1
        User::firstOrCreate(
            ['email' => 'master1@test.com'],
            [
                'name' => 'Мастер Алексей',
                'password' => bcrypt('password'),
                'role' => 'master',
            ]
        );

        // Мастер 2
        User::firstOrCreate(
            ['email' => 'master2@test.com'],
            [
                'name' => 'Мастер Сергей',
                'password' => bcrypt('password'),
                'role' => 'master',
            ]
        );

        // Получаем ID мастеров для назначения заявок
        $master1 = User::where('email', 'master1@test.com')->first();
        $master2 = User::where('email', 'master2@test.com')->first();

        // Создание/обновление заявок (чтобы избежать дубликатов при повторном запуске)
        ServiceRequest::updateOrCreate(
            ['clientName' => 'Клиент Петров', 'phone' => '+79001234567'],
            [
                'address' => 'ул. Ленина, 10',
                'problemText' => 'Протекает кран',
                'status' => 'new',
                'assignedTo' => null,
            ]
        );

        ServiceRequest::updateOrCreate(
            ['clientName' => 'Клиент Сидорова', 'phone' => '+79007654321'],
            [
                'address' => 'пр. Мира, 5',
                'problemText' => 'Не работает электрика',
                'status' => 'assigned',
                'assignedTo' => $master1->id,
            ]
        );

        ServiceRequest::updateOrCreate(
            ['clientName' => 'Клиент Иванов', 'phone' => '+79001112233'],
            [
                'address' => 'ул. Садовая, 3',
                'problemText' => 'Замена батареи',
                'status' => 'in_progress',
                'assignedTo' => $master2->id,
            ]
        );
    }
}
