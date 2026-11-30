<x-form.input name="name" label="Назва" type="text" :value="$record->name" />
<x-form.input name="brand" label="Бренд" type="text" :value="$record->brand" />
<label class="form-label" for="description">Опис</label>
<textarea class="form-control mb-3 @error('description') is-invalid @enderror" id="description" name="description">{{ old('description', $record->description) }}</textarea>
@error('description')<p class="text-danger">{{ $message }}</p>@enderror
<x-form.select name="category_id" label="Категорія" :options="$options['category_id']" :value="$record->category_id" />
<input type="hidden" name="is_active" value="0">
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $record->is_active ?? true))><label class="form-check-label" for="is_active">Активний</label></div>
@error('is_active')<p class="text-danger">{{ $message }}</p>@enderror
