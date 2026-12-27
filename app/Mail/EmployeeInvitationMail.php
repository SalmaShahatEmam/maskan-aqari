<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmployeeInvitationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $name,
        public string $companyName,
        public string $roleName,
        public string $email,
        public string $phone,
        public string $plainPassword,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name', 'Maskan Aqari')
            ),
            subject: 'دعوة للانضمام إلى فريق العمل | ' . $this->companyName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.employee-invitation',
            with: [
                'name' => $this->name,
                'companyName' => $this->companyName,
                'roleName' => $this->roleName,
                'email' => $this->email,
                'phone' => $this->phone,
                'plainPassword' => $this->plainPassword,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
