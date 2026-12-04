<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use App\Http\Requests\EntityRequest;
use App\Models\Category;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends EntityRequest
{
    protected string $model = Category::class;

    public function rules(): array
    {
        return [
            'name' => [$this->presence(), 'string', 'min:3', 'max:255'],
            'slug' => [$this->presence(), 'string', 'alpha_dash', 'max:255', Rule::unique('categories', 'slug')->ignore($this->record())],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
