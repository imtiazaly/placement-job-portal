<?php

namespace App\Notifications;

use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    public int $timeout = 30;

    public function __construct(
        public readonly Application $application,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly ?string $note = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->application->opportunity->title ?? 'your application';
        $company = $this->application->opportunity->company->name ?? 'the employer';
        $name = $notifiable instanceof User ? $notifiable->name : 'there';

        $mail = (new MailMessage)
            ->subject("Application Status Update: {$title}")
            ->greeting("Hello {$name},")
            ->line("Your application for **{$title}** at **{$company}** has been updated.")
            ->line("Stage changed from **{$this->fromStatus}** to **{$this->toStatus}**.");

        if ($this->note !== null && trim($this->note) !== '') {
            $mail->line("Note: {$this->note}");
        }

        return $mail->line('Thank you for using our placement portal.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'application_id' => $this->application->id,
            'from_status' => $this->fromStatus,
            'to_status' => $this->toStatus,
            'note' => $this->note,
        ];
    }
}
