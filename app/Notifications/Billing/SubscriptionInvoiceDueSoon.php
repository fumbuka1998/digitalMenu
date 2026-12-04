<?php

namespace App\Notifications\Billing;

use App\Models\SubscriptionInvoice;
use App\Support\Tenancy\TenantScope;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionInvoiceDueSoon extends Notification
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
            'event' => 'invoice_due_soon',
            'title' => 'Subscription invoice due soon',
            'message' => "Invoice {$this->invoice->invoice_number} is due on {$this->invoice->due_date?->toDateString()}. Balance due: {$this->invoice->balance_due} {$this->invoice->currency}.",
            'tenant_id' => $this->invoice->tenant_id,
            'tenant_slug' => $slug,
            'invoice_id' => $this->invoice->id,
            'invoice_public_id' => $this->invoice->public_id,
            'invoice_number' => $this->invoice->invoice_number,
            'amount_due' => (string) $this->invoice->balance_due,
            'currency' => $this->invoice->currency,
            'due_date' => $this->invoice->due_date?->toDateString(),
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
            ->line('Amount due: '.($data['amount_due'] ?? '0.00').' '.($data['currency'] ?? ''))
            ->line('Due date: '.($data['due_date'] ?? '—'));
        if (! empty($data['url'])) {
            $mail->action('View invoice', url($data['url']));
        }

        return $mail->line('Submit payment early to keep service uninterrupted.');
    }
}
