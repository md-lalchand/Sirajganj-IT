<?php

namespace App\Notifications;

use App\Models\CommercialInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CommercialInvoiceNotification extends Notification
{
    use Queueable;

    public function __construct(
        public CommercialInvoice $invoice,
        public bool $renewalReminder = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->invoice;
        $tenant = $invoice->subscription?->tenant;
        $mail = (new MailMessage)
            ->subject($this->renewalReminder ? 'Subscription renewal reminder · '.$invoice->invoice_number : 'Payment receipt · '.$invoice->invoice_number)
            ->greeting('Hello '.$invoice->customer?->name.',')
            ->line($this->renewalReminder
                ? 'Your Sirajganj-IT subscription period is approaching its renewal date.'
                : 'We have received your subscription payment. Your invoice details are below.')
            ->line('Invoice: '.$invoice->invoice_number)
            ->line('Amount: '.$invoice->currency.' '.number_format((float) $invoice->amount, 2))
            ->line('Status: '.strtoupper($invoice->status));

        if ($invoice->due_at) {
            $mail->line('Due date: '.$invoice->due_at->toFormattedDateString());
        }

        if ($tenant) {
            $mail->action('Open billing portal', route('saas.workspace.billing', $tenant));
        }

        return $mail->line('Thank you for choosing Sirajganj-IT.');
    }
}
