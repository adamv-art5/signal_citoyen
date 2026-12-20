<?php

namespace Tests\Feature;

use App\Mail\SignalementStatutChange;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SignalementStatutMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_mail_is_sent_to_the_owner_on_status_change(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'citoyen@example.com']);
        $signalement = Signalement::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($this->admin())
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'en_cours'])
            ->assertSessionHas('success');

        Mail::assertSent(SignalementStatutChange::class, function (SignalementStatutChange $mail) use ($signalement) {
            return $mail->hasTo('citoyen@example.com')
                && $mail->signalement->is($signalement)
                && $mail->ancienStatut === 'en_attente'
                && $mail->nouveauStatut === 'en_cours';
        });
        Mail::assertSentCount(1);
    }

    public function test_internal_notification_is_still_created(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $signalement = Signalement::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($this->admin())
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'en_cours']);

        $this->assertSame(1, $owner->unreadNotifications()->count());

        $notification = $owner->unreadNotifications()->first();
        $this->assertStringContainsString("#{$signalement->id}", $notification->data['message']);
        $this->assertStringContainsString('en_cours', $notification->data['message']);
        $this->assertSame("/signalements/{$signalement->id}", $notification->data['url']);
    }

    public function test_status_history_and_update_still_work(): void
    {
        Mail::fake();

        $signalement = Signalement::factory()->create();

        $this->actingAs($this->admin())
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'en_cours']);

        $this->assertSame('en_cours', $signalement->fresh()->statut);
        $this->assertDatabaseHas('historique_statuts', [
            'signalement_id' => $signalement->id,
            'ancien_statut'  => 'en_attente',
            'nouveau_statut' => 'en_cours',
        ]);
    }

    public function test_no_mail_and_no_notification_when_transition_is_not_allowed(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $signalement = Signalement::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($this->admin())
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'resolu'])
            ->assertSessionHas('error');

        Mail::assertNothingSent();
        $this->assertSame(0, $owner->unreadNotifications()->count());
        $this->assertSame('en_attente', $signalement->fresh()->statut);
    }

    public function test_mail_failure_does_not_cancel_the_status_change(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));

        $owner = User::factory()->create();
        $signalement = Signalement::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($this->admin())
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'en_cours'])
            ->assertSessionHas('success');

        $this->assertSame('en_cours', $signalement->fresh()->statut);
        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_citoyen_cannot_change_status(): void
    {
        Mail::fake();

        $citoyen = User::factory()->create();
        $citoyen->assignRole('citoyen');
        $signalement = Signalement::factory()->create();

        $this->actingAs($citoyen)
            ->post("/admin/signalements/{$signalement->id}/statut", ['statut' => 'en_cours'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_mail_content(): void
    {
        $owner = User::factory()->create(['name' => 'Fatima']);
        $signalement = Signalement::factory()->create(['user_id' => $owner->id, 'titre' => 'Trottoir cassé']);

        $mail = new SignalementStatutChange($signalement, 'en_attente', 'en_cours');

        $mail->assertHasSubject("Votre signalement #{$signalement->id} a changé de statut");
        $mail->assertSeeInHtml('Fatima');
        $mail->assertSeeInHtml('Trottoir cassé');
        $mail->assertSeeInHtml('En attente');
        $mail->assertSeeInHtml('En cours');
        $mail->assertSeeInHtml(route('signalements.show', $signalement), false);
    }
}
