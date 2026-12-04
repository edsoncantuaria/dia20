<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\ReminderPreference;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'demo@dia20.example'],
            [
                'name' => 'Usuário Demo',
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        $business = Business::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'cnpj' => '11222333000181',
            ],
            [
                'name' => 'Loja da Maria',
                'opened_at' => '2024-01-10',
                'activity' => 'comercio_industria',
            ]
        );

        ReminderPreference::query()->updateOrCreate(
            ['business_id' => $business->id],
            [
                'remind_7d' => true,
                'remind_3d' => true,
                'remind_on_day' => true,
            ]
        );
    }
}
