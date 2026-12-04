<?php

namespace App\Notifications\Billing;

use App\Models\SubscriptionInvoice;
use App\Support\Tenancy\TenantScope;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionInvoicePaid extends Notification
{
    use Queueable;

    public function __construct(public SubscriptionInvoice $invoice, public ?string $dedupeKey = null) {}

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
            'event' => 'invoice_paid',
            'title' => 'Subscription invoice paid',
            'message' => "Invoice {$this->invoice->invoice_number} has been settled.",
            'tenant_id' => $this->invoice->tenant_id,
            'tenant_slug' => $slug,
            'invoice_id' => $this->invoice->id,
            'invoice_public_id' => $this->invoice->public_id,
            'invoice_number' => $this->invoice->invoice_number,
            'amount_paid' => (string) $this->invoice->amount_paid,
            'currency' => $this->invoice->currency,
            'status' => $this->invoice->status->value,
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
            ->line('Amount paid: '.($data['amount_paid'] ?? '0.00').' '.($data['currency'] ?? ''));
        if (! empty($data['url'])) {
            $mail->action('View invoice', url($data['url']));
        }

        return $mail->line('Thank you for your payment.');
    }
}
