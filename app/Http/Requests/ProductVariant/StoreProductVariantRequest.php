<?php

declare(strict_types=1);

namespace App\Http\Requests\ProductVariant;

use App\Http\Requests\EntityRequest;
use App\Models\ProductVariant;
use Illuminate\Validation\Rule;

class StoreProductVariantRequest extends EntityRequest
{
    protected string $model = ProductVariant::class;

    public static function variantRules(?int $id = null, bool $updating = false): array
    {
        $presence = $updating ? 'sometimes' : 'required';

        return [
            'sku' => [$presence, 'string', 'max:255', Rule::unique('product_variants', 'sku')->ignore($id)],
            'size' => [$presence, 'string', 'max:255'],
            'color' => [$presence, 'string', 'max:255'],
            'price' => [$presence, 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => [$presence, 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    public function rules(): array
    {
        return ['product_id' => [$this->record() ? 'sometimes' : 'required', 'integer', 'exists:products,id']]
            + self::variantRules($this->record()?->id, $this->record() !== null);
    }
}
