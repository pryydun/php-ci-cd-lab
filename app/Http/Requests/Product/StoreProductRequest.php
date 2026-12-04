<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Http\Requests\EntityRequest;
use App\Http\Requests\ProductVariant\StoreProductVariantRequest;
use App\Models\Product;

class StoreProductRequest extends EntityRequest
{
    protected string $model = Product::class;

    public function rules(): array
    {
        $rules = [
            'name' => [$this->presence(), 'string', 'min:3', 'max:255'],
            'brand' => [$this->presence(), 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
        if (! $this->record()) {
            $rules += [
                'price' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99'],
                'variants' => ['sometimes', 'array', 'min:1'],
                'variants.*' => ['required', 'array:sku,size,color,price,stock'],
            ];
            foreach (StoreProductVariantRequest::variantRules() as $field => $rule) {
                $rules['variants.*.'.$field] = $rule;
            }
            $rules['variants.*.sku'][] = 'distinct';
            // Retain the original lab-5 JSON contract for /products.
            if ($this->routeIs('products.store')) {
                $rules['price'][0] = 'required_without:variants';
                $rules['variants'][0] = 'required_without:price';
            }
        }

        return $rules;
    }
}
