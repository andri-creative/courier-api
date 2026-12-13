<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'vehicle_type' => 'motorcycle',
            'license_plate' => 'L 1234 AB',
            'city' => 'Surabaya',
            'level' => 3,
        ], $overrides);
    }

    public function test_index_is_paginated(): void
    {
        Courier::factory()->count(20)->create();

        $this->getJson('/api/couriers?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 20);
    }

    public function test_index_is_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Charlie']);
        Courier::factory()->create(['name' => 'Alpha']);
        Courier::factory()->create(['name' => 'Bravo']);

        $this->getJson('/api/couriers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Bravo')
            ->assertJsonPath('data.2.name', 'Charlie');
    }

    public function test_index_can_be_sorted_by_registration_date(): void
    {
        Courier::factory()->create(['name' => 'Alpha', 'created_at' => now()->subDays(1)]);
        Courier::factory()->create(['name' => 'Bravo', 'created_at' => now()->subDays(3)]);
        Courier::factory()->create(['name' => 'Charlie', 'created_at' => now()->subDays(2)]);

        $this->getJson('/api/couriers?sort=created_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Charlie')
            ->assertJsonPath('data.2.name', 'Bravo');
    }

    public function test_index_can_search_by_name_words(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Siti Rahma']);

        $this->getJson('/api/couriers?search=budi+agung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    }

    public function test_index_can_filter_by_levels(): void
    {
        foreach (range(1, 5) as $level) {
            Courier::factory()->create(['level' => $level]);
        }

        $response = $this->getJson('/api/couriers?level=2,3')->assertOk();

        $this->assertEqualsCanonicalizing([2, 3], collect($response->json('data'))->pluck('level')->all());
    }

    public function test_index_rejects_invalid_query_parameters(): void
    {
        $this->getJson('/api/couriers?level=9&sort=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level', 'sort']);
    }

    public function test_show_returns_courier(): void
    {
        $courier = Courier::factory()->create();

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.phone', $courier->phone);
    }

    public function test_show_returns_404_when_not_found(): void
    {
        $this->getJson('/api/couriers/999')->assertNotFound();
    }

    public function test_store_saves_courier_to_database(): void
    {
        $this->postJson('/api/couriers', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Budi Santoso');

        $this->assertDatabaseHas('couriers', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'level' => 3,
        ]);
    }

    public function test_store_validates_input(): void
    {
        $this->postJson('/api/couriers', [
            'phone' => 'abc',
            'vehicle_type' => 'rocket',
            'level' => 6,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'vehicle_type', 'level']);

        $this->assertDatabaseCount('couriers', 0);
    }

    public function test_store_rejects_duplicate_phone(): void
    {
        Courier::factory()->create(['phone' => '081234567890']);

        $this->postJson('/api/couriers', $this->validPayload(['email' => 'lain@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_update_saves_changes_to_database(): void
    {
        $courier = Courier::factory()->create(['name' => 'Lama', 'level' => 1]);

        $this->putJson("/api/couriers/{$courier->id}", [
            'name' => 'Baru',
            'level' => 5,
            'phone' => $courier->phone, // nomor sendiri tidak dianggap duplikat
        ])->assertOk();

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'Baru', 'level' => 5]);
        $this->assertDatabaseMissing('couriers', ['id' => $courier->id, 'name' => 'Lama']);
    }

    public function test_update_validates_input(): void
    {
        $courier = Courier::factory()->create();

        $this->putJson("/api/couriers/{$courier->id}", ['level' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_destroy_removes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $this->deleteJson("/api/couriers/{$courier->id}")->assertNoContent();

        $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);
    }
}
