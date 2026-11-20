<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\EmployeeController;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class ApiDashboardTest extends TestCase
{
    public function test_dashboard_endpoints_dispatch_to_the_authenticated_users_role(): void
    {
        $roleControllers = [
            'admin' => AdminController::class,
            'pegawai' => EmployeeController::class,
            'pelanggan' => CustomerController::class,
        ];

        foreach (['/api/v1/dashboard', '/api/v1/customer/dashboard'] as $path) {
            foreach ($roleControllers as $role => $controllerClass) {
                $user = new User;
                $user->forceFill([
                    'id' => 20,
                    'name' => 'Mobile User',
                    'email' => 'mobile@example.com',
                    'role' => $role,
                    'status' => 'aktif',
                ]);
                Sanctum::actingAs($user);

                $controller = Mockery::mock($controllerClass);
                $controller->shouldReceive('dashboard')
                    ->once()
                    ->andReturn(response()->json(['data' => ['dashboard_role' => $role]]));
                $this->app->instance($controllerClass, $controller);

                $this->getJson($path)
                    ->assertOk()
                    ->assertJsonPath('data.dashboard_role', $role);
            }
        }
    }
}
