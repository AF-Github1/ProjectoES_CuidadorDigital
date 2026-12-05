<?php

namespace App\Mail;

use App\Models\Nucleus;
use App\Models\NucleusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertNotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly NucleusNotification $alertNotification,
        public readonly Nucleus $nucleus,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = match ($this->alertNotification->severity->value) {
            'critical' => '[URGENTE]',
            'warning' => '[AVISO]',
            default => '[INFO]',
        };

        return new Envelope(
            subject: "{$prefix} Cuidador Digital — {$this->nucleus->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.alert-notification',
            with: [
                'notification' => $this->alertNotification,
                'nucleus' => $this->nucleus,
                'appUrl' => rtrim((string) config('app.url', 'https://cuidadordigital.store'), '/').'/inicio',
            ],
        );
    }
}
