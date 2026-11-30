<x-form.select name="customer_id" label="Покупець" :options="$customers" :value="$record->customer_id" />
<p>Валюта — гривня. Позначте SKU та введіть кількість. Зняття всіх позначок очищує кошик.</p>
<input type="hidden" name="selection_submitted" value="1">
@php($selected = session()->hasOldInput('selection_submitted') ? (array) old('variants', []) : $record->variants->pluck('id')->all())
@forelse($variants as $v)
<div class="row g-2 mb-3 align-items-center">
<div class="col-md-8"><div class="form-check">
<input class="form-check-input" type="checkbox" name="variants[]" id="variant_{{ $v->id }}" value="{{ $v->id }}" @checked(in_array($v->id, $selected))>
<label class="form-check-label" for="variant_{{ $v->id }}">{{ $v->sku }} — {{ $v->product->name }}, {{ $v->size }}, {{ $v->color }}; {{ $v->price }} грн; на складі {{ $v->stock }}</label>
</div></div>
<div class="col-md-4"><label class="form-label" for="qty_{{ $v->id }}">Кількість</label>
<input class="form-control" type="number" min="1" name="quantities[{{ $v->id }}]" id="qty_{{ $v->id }}" value="{{ old('quantities.'.$v->id, $record->variants->firstWhere('id', $v->id)?->pivot->quantity ?? 1) }}">
@error('quantities.'.$v->id)<p class="text-danger">{{ $message }}</p>@enderror</div></div>
@empty<p>Немає доступних SKU. Спочатку додайте товар та його варіант.</p><input type="hidden" name="quantities[0]" value="1">@endforelse
@error('variants')<p class="text-danger">{{ $message }}</p>@enderror
