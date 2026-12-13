<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'phone' => '081234567890',
            'level' => 3,
        ]);

        Courier::factory()->count(49)->create();
    }
}
