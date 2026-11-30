<x-form.select name="product_id" label="Товар" :options="$options['product_id']" :value="$record->product_id" />
<x-form.input name="sku" label="Артикул SKU" type="text" :value="$record->sku" />
<x-form.input name="size" label="Розмір" type="text" :value="$record->size" />
<x-form.input name="color" label="Колір" type="text" :value="$record->color" />
<x-form.input name="price" label="Ціна, грн" type="number" :value="$record->price" step="0.01" min="0" />
<x-form.input name="stock" label="Залишок" type="number" :value="$record->stock" min="0" />
