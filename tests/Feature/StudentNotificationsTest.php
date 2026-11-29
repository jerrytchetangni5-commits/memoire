<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireRejeteNotification;
use App\Notifications\MemoireValideNotification;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudentNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_and_mark_their_notifications_as_read(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'etudiant', 'actif' => true]);
        $otherStudent = User::factory()->create(['role' => 'etudiant', 'actif' => true]);

        $student->notify(new WelcomeNotification);
        $otherStudent->notify(new WelcomeNotification);

        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->get(route('etudiant.notifications.index'))
            ->assertOk()
            ->assertSeeText('Notifications')
            ->assertSeeText('Bienvenue')
            ->assertSeeText('Votre compte a été créé avec succès.')
            ->assertSee('1 notifications non lues', false);

        $this->patch(route('etudiant.notifications.read', $notification->id))
            ->assertRedirect(route('etudiant.notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(1, $otherStudent->unreadNotifications()->count());

        $this->patch(route('etudiant.notifications.read-all'))
            ->assertRedirect(route('etudiant.notifications.index'));

        $this->assertSame(0, $student->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $otherStudent->fresh()->unreadNotifications()->count());
    }

    public function test_student_cannot_mark_another_students_notification_as_read(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'etudiant', 'actif' => true]);
        $otherStudent = User::factory()->create(['role' => 'etudiant', 'actif' => true]);
        $otherStudent->notify(new WelcomeNotification);
        $notification = $otherStudent->notifications()->firstOrFail();

        $this->actingAs($student)
            ->patch(route('etudiant.notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_memoire_decisions_are_saved_to_the_student_inbox(): void
    {
        Mail::fake();
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $student = User::factory()->create(['role' => 'etudiant', 'actif' => true]);
        $memoire = Memoire::create([
            'titre' => 'Mémoire de test',
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'valide',
        ]);

        $student->notify(new MemoireValideNotification($memoire));
        $memoire->motif_rejet = 'Document incomplet.';
        $student->notify(new MemoireRejeteNotification($memoire));

        $this->assertSame(
            'Mémoire validé',
            $student->notifications()->where('type', MemoireValideNotification::class)->firstOrFail()->data['title'],
        );
        $rejet = $student->notifications()->where('type', MemoireRejeteNotification::class)->firstOrFail();
        $this->assertSame('Mémoire rejeté', $rejet->data['title']);
        $this->assertStringContainsString('Document incomplet.', $rejet->data['message']);
    }
}
