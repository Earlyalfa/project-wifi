<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
{
    public function test_employee_can_view_their_api_profile(): void
    {
        $user = new User;
        $user->forceFill([
            'id' => 5,
            'name' => 'Petugas WiFi',
            'email' => 'petugas@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/employee/profile')
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Petugas WiFi')
            ->assertJsonPath('data.user.role', 'pegawai');
    }

    public function test_customer_cannot_access_employee_api(): void
    {
        $user = new User;
        $user->forceFill([
            'id' => 8,
            'name' => 'Pelanggan WiFi',
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/employee/profile')->assertForbidden();
    }

    public function test_customer_cannot_access_mobile_customer_list_alias(): void
    {
        $user = new User;
        $user->forceFill([
            'id' => 9,
            'name' => 'Pelanggan WiFi',
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/customers')->assertForbidden();
    }
}
