<?php
namespace App\Notifications;
use App\Models\Order;
use App\Services\EmailTemplateRenderer;
use App\Support\Persian;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
class OrderPaidNotification extends Notification
{
    public function __construct(private Order $order) {}
    public function via(object $notifiable): array { return ['mail']; }
    public function toMail(object $notifiable): MailMessage
    {
        $rendered = EmailTemplateRenderer::render('order_paid', [
            'site_name' => \App\Models\Setting::get('site_name', 'آرمان'),
            'customer_name' => $this->order->customer_name,
            'order_number' => $this->order->number,
            'order_total' => Persian::price($this->order->total),
            'order_status' => $this->order->statusLabel(),
        ], null, $this->order->site_id);
        return (new MailMessage)
            ->subject($rendered['subject'])
            ->line($rendered['body']);
    }
}
