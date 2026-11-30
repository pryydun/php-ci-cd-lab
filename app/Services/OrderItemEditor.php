<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderItemEditor
{
    public function save(?OrderItem $item, array $data): void
    {
        DB::transaction(function () use ($item, $data) {
            $order = Order::lockForUpdate()->findOrFail($item?->order_id ?? $data['order_id']);
            $this->editable($order);
            if ($item) {
                $item = OrderItem::where('order_id', $order->id)->lockForUpdate()->findOrFail($item->id);
            }
            // Existing line snapshots and SKU are immutable; only quantity changes.
            $variant = ProductVariant::with('product')->lockForUpdate()->findOrFail($item?->variant_id ?? $data['variant_id']);
            $delta = (int) $data['quantity'] - ($item?->quantity ?? 0);
            if ($delta > 0 && (! $variant->product->is_active || $variant->stock < $delta)) {
                throw ValidationException::withMessages(['quantity' => 'Товар недоступний або недостатній залишок.']);
            }
            if ($delta > 0) {
                $changed = ProductVariant::whereKey($variant->id)->where('stock', '>=', $delta)->decrement('stock', $delta);
                if ($changed !== 1) {
                    throw ValidationException::withMessages(['quantity' => 'Залишок змінився. Повторіть операцію.']);
                }
            } elseif ($delta < 0) {
                $variant->increment('stock', -$delta);
            }
            if ($item) {
                $item->update(['quantity' => $data['quantity']]);
            } else {
                $order->items()->create([
                    'variant_id' => $variant->id, 'quantity' => $data['quantity'], 'unit_price' => $variant->price,
                    'product_label' => Str::limit($variant->product->name.' / '.$variant->size.' / '.$variant->color, 255, ''),
                ]);
            }
            $this->recalculate($order);
        });
    }

    public function delete(OrderItem $item): void
    {
        DB::transaction(function () use ($item) {
            $order = Order::lockForUpdate()->findOrFail($item->order_id);
            $this->editable($order);
            $item = OrderItem::where('order_id', $order->id)->lockForUpdate()->findOrFail($item->id);
            if ($order->items()->count() <= 1) {
                throw ValidationException::withMessages(['record' => 'Останню позицію не можна видалити. Скасуйте замовлення.']);
            }
            ProductVariant::whereKey($item->variant_id)->increment('stock', $item->quantity);
            $item->delete();
            $this->recalculate($order);
        });
    }

    private function editable(Order $order): void
    {
        if ($order->status !== 'new') {
            throw ValidationException::withMessages(['record' => 'Склад можна змінювати лише в новому замовленні.']);
        }
    }

    private function recalculate(Order $order): void
    {
        $cents = $order->items()->get()->sum(fn ($i) => (int) round((float) $i->unit_price * 100) * $i->quantity);
        if ($cents > 999999999999) {
            throw ValidationException::withMessages(['quantity' => 'Перевищено максимальну суму замовлення.']);
        }
        $order->update(['total' => $cents / 100]);
    }
}
