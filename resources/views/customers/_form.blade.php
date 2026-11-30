<x-form.input name="name" label="Ім’я" type="text" :value="$record->name" />
<x-form.input name="email" label="Електронна пошта" type="email" :value="$record->email" />
<x-form.input name="password" label="Пароль (при редагуванні можна залишити порожнім)" type="password" :value="$record->password" />
<x-form.input name="phone" label="Телефон" type="text" :value="$record->phone" />
<label class="form-label" for="default_address">Адреса</label>
<textarea class="form-control mb-3 @error('default_address') is-invalid @enderror" id="default_address" name="default_address">{{ old('default_address', $record->default_address) }}</textarea>
@error('default_address')<p class="text-danger">{{ $message }}</p>@enderror
<x-form.input name="loyalty_code" label="Код покупця" type="text" :value="$record->loyalty_code" />
<input type="hidden" name="is_active" value="0">
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $record->is_active ?? true))><label class="form-check-label" for="is_active">Активний</label></div>
@error('is_active')<p class="text-danger">{{ $message }}</p>@enderror
