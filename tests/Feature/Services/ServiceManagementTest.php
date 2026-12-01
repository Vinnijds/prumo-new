<?php

namespace Tests\Feature\Services;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Service;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_service()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Limpeza de painéis',
            'description' => 'Limpeza e inspeção visual',
            'price' => '45.00',
            'duration_days' => 1,
            'status' => 'active'
        ]);

        $response->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseHas('services', [
            'name' => 'Limpeza de painéis',
            'duration_days' => 1,
            'price' => '45.00'
        ]);
    }
}
