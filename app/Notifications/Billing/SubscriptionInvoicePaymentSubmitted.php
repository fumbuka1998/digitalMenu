<?php

namespace App\Notifications\Billing;

use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionTransaction;
use App\Support\Tenancy\TenantScope;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionInvoicePaymentSubmitted extends Notification
{
    use Queueable;

    public function __construct(
        public SubscriptionInvoice $invoice,
        public SubscriptionTransaction $transaction,
        public ?string $dedupeKey = null,
    ) {}

    public function via(object $notifiable): array
    {
        return config('subscriptions.notifications.channels', ['database']);
    }

    public function toDatabase(object $notifiable): array
    {
        $tenant = $this->invoice->relationLoaded('tenant')
            ? $this->invoice->tenant
            : $this->invoice->tenant()->withoutGlobalScope(TenantScope::class)->first();
        $slug = $tenant?->slug;

        return [
            'category' => 'billing',
            'event' => 'invoice_payment_submitted',
            'title' => 'Invoice payment submitted',
            'message' => "Payment {$this->transaction->transaction_number} ({$this->transaction->amount} {$this->transaction->currency}) was submitted for invoice {$this->invoice->invoice_number} and is pending verification.",
            'tenant_id' => $this->invoice->tenant_id,
            'tenant_slug' => $slug,
            'invoice_id' => $this->invoice->id,
            'invoice_public_id' => $this->invoice->public_id,
            'invoice_number' => $this->invoice->invoice_number,
            'transaction_id' => $this->transaction->id,
            'transaction_number' => $this->transaction->transaction_number,
            'amount' => (string) $this->transaction->amount,
            'currency' => $this->transaction->currency,
            'status' => $this->transaction->status->value,
            'dedupe_key' => $this->dedupeKey,
            'url' => $slug ? '/'.$slug.'/subscription/invoices/'.$this->invoice->public_id : null,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toDatabase($notifiable);
        $mail = (new MailMessage)
            ->subject('[TamuTap] '.$data['title'])
            ->line($data['message'])
            ->line('Amount: '.($data['amount'] ?? '0.00').' '.($data['currency'] ?? ''))
            ->line('Transaction: '.($data['transaction_number'] ?? '—'));
        if (! empty($data['url'])) {
            $mail->action('View invoice', url($data['url']));
        }

        return $mail->line('Your payment is pending verification; invoice balance will update after confirmation.');
    }
}
