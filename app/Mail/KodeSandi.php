<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KodeSandi extends Mailable
{
    public function __construct(public readonly string $kode, public readonly int $menit) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode verifikasi SANDIKA');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.kode-sandi');
    }
}
