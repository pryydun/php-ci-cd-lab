<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductCreatedNotification extends Notification
{
    public function __construct(private readonly Product $product) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Товар створено')->line('Товар «'.$this->product->name.'» успішно додано до каталогу.')
            ->action('Переглянути товар', route('catalog.show', $this->product));
    }
}
