<?php

namespace Sirajganj\CmsAddons\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Sirajganj\CmsAddons\Models\Order;

class SoftwareOrderFulfilled extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $downloadUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'আপনার সফটওয়্যার অর্ডার প্রস্তুত');
    }

    public function content(): Content
    {
        return new Content(view: 'cms-addons::emails.order-fulfilled');
    }
}
