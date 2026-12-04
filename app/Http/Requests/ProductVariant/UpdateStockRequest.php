<?php

declare(strict_types=1);

namespace App\Http\Requests\ProductVariant;

class UpdateStockRequest extends UpdateProductVariantRequest
{
    public function rules(): array
    {
        return ['stock' => ['required', 'integer', 'min:0', 'max:2147483647']];
    }
}
