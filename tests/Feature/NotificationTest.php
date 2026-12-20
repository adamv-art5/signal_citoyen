<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/notifications')
            ->assertOk();
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new GeneralNotification('Test', '/dashboard'));

        $notification = $user->unreadNotifications()->first();

        $this->actingAs($user)
            ->post("/notifications/{$notification->id}/read")
            ->assertRedirect('/dashboard');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_as_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new GeneralNotification('A'));
        $user->notify(new GeneralNotification('B'));

        $this->actingAs($user)->post('/notifications/read-all');

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_latest_returns_unread_count(): void
    {
        $user = User::factory()->create();
        $user->notify(new GeneralNotification('Test'));

        $this->actingAs($user)
            ->getJson('/notifications/latest')
            ->assertOk()
            ->assertJson(['count' => 1]);
    }

    public function test_user_cannot_read_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new GeneralNotification('Private'));

        $notification = $owner->unreadNotifications()->first();

        $this->actingAs($other)
            ->post("/notifications/{$notification->id}/read")
            ->assertNotFound();
    }
}