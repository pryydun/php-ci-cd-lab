<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Product;
use App\Notifications\ProductCreatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendProductCreatedNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public readonly int $productId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $product = Product::with('user')->find($this->productId);
        if ($product?->user?->is_active) {
            $product->user->notify(new ProductCreatedNotification($product));
        }
    }
}
