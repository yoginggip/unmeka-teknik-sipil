<?php

namespace App\Mail;

use App\Models\PesanMasuk;
use App\Models\SiteConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PesanBalasanMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PesanMasuk $pesan,
        public readonly string $balasan,
        public readonly string $adminNama,
    ) {}

    public function envelope(): Envelope
    {
        $cfg = SiteConfig::getValue('admin_pengaturan', []);
        $replyEmail = filter_var($cfg['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'mail@unmeka.ac.id';
        // Cegah CRLF header injection pada subjek
        $safeTopik = preg_replace('/[\r\n]+/', ' ', $this->pesan->topik) ?: 'Pertanyaan';

        return new Envelope(
            replyTo: [new Address($replyEmail, 'Program Studi S1 Teknik Sipil UNMEKA')],
            subject: "Re: {$safeTopik} — Teknik Sipil UNMEKA",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pesan-balasan',
        );
    }
}
