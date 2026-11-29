<?php

namespace App\Notifications;

use App\Models\Memoire;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemoireRejeteNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Memoire $memoire) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre mémoire a été rejeté')
            ->greeting("Bonjour {$notifiable->prenom},")
            ->line("Votre mémoire « {$this->memoire->titre} » a été rejeté.")
            ->line("Motif : {$this->memoire->motif_rejet}")
            ->line('Vous pouvez corriger et déposer une nouvelle version.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Mémoire rejeté',
            'message' => "Votre mémoire « {$this->memoire->titre} » a été rejeté. Motif : {$this->memoire->motif_rejet}",
            'memoire_id' => $this->memoire->id,
            'memoire_titre' => $this->memoire->titre,
        ];
    }
}
