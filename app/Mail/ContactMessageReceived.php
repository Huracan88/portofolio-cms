<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        $name = trim(str_replace(["\r", "\n"], ' ', $this->contactMessage->name));
        $rawSubject = $this->contactMessage->subject;
        $cleanSubject = is_string($rawSubject) ? trim(str_replace(["\r", "\n"], ' ', $rawSubject)) : '';
        $appNameConfig = config('app.name', 'Portfolio');
        $appName = is_string($appNameConfig) && $appNameConfig !== '' ? $appNameConfig : 'Portfolio';
        $appName = trim(str_replace(["\r", "\n"], ' ', $appName));

        $subject = filled($cleanSubject)
            ? '['.$appName.'] '.$cleanSubject
            : '['.$appName.'] Nuevo mensaje de '.$name;

        return new Envelope(
            subject: $subject,
            replyTo: [
                new Address($this->contactMessage->email, $name),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-message',
            text: 'emails.contact-message-plain',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
