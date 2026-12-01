<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewEnquiry extends Notification
{
    public function __construct(public Lead $lead) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->lead->leadable?->title ?? 'your listing';

        return (new MailMessage)
            ->subject("New enquiry about {$title}")
            ->greeting("You have a new enquiry")
            ->line("{$this->lead->name} wrote about \"{$title}\":")
            ->line($this->lead->message)
            ->line('Reply to: '.$this->lead->email.($this->lead->phone ? ' or '.$this->lead->phone : ''))
            ->action('Read it in your dashboard', route('dashboard.enquiries.index'))
            ->line('You are receiving this because someone used the enquiry form on your MAGAS listing.');
    }
}
