<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('notifications');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('icon')->default('bell');
            $table->string('color')->default('indigo');
            $table->text('message');
            $table->string('url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_customer_can_read_notifications_in_common_and_customer_routes(): void
    {
        $customer = $this->createUser('pelanggan');
        $notification = $this->createNotification($customer);
        Sanctum::actingAs($customer);

        foreach (['/api/v1/notifications', '/api/v1/customer/notifications'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('unread_count', 1)
                ->assertJsonPath('notifications.0.id', $notification->id)
                ->assertJsonPath('notifications.0.message', 'Pembayaran berhasil diperbarui.')
                ->assertJsonPath('data.unread_count', 1)
                ->assertJsonPath('data.notifications.0.id', $notification->id);
        }
    }

    public function test_employee_can_read_and_mark_own_notifications_as_read(): void
    {
        $employee = $this->createUser('pegawai');
        $notification = $this->createNotification($employee);
        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/employee/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.notifications.0.id', $notification->id);

        $this->patchJson("/api/v1/notifications/{$notification->id}/read")
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $employee->id,
            'is_read' => true,
        ]);
    }

    public function test_notification_routes_cannot_read_another_users_notification(): void
    {
        $customer = $this->createUser('pelanggan');
        $otherUser = $this->createUser('pegawai');
        $notification = $this->createNotification($otherUser);
        Sanctum::actingAs($customer);

        $this->patchJson("/api/v1/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => false,
        ]);
    }

    private function createUser(string $role): User
    {
        $user = new User;
        $user->forceFill([
            'name' => ucfirst($role).' Test',
            'email' => $role.'-'.uniqid().'@example.com',
            'role' => $role,
            'status' => 'aktif',
        ]);
        $user->save();

        return $user;
    }

    private function createNotification(User $user): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'type' => 'pembayaran',
            'message' => 'Pembayaran berhasil diperbarui.',
        ]);
    }
}
