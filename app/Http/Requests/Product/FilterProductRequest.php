<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Http\Requests\PaginationRequest;

class FilterProductRequest extends PaginationRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
