<x-form.select name="cart_id" label="Кошик" :options="$carts" :value="$record->cart_id" />
<x-form.select name="variant_id" label="Варіант товару" :options="$variants" :value="$record->variant_id" />
<x-form.input name="quantity" label="Кількість" type="number" min="1" :value="$record->quantity ?? 1" />
