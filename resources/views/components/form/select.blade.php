@props(['name', 'label', 'options', 'value' => null])
<div class="mb-3">
<label for="{{ $name }}" class="form-label">{{ $label }}</label>
<select name="{{ $name }}" id="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
<option value="">— Оберіть —</option>
@foreach($options as $id => $text)<option value="{{ $id }}" @selected((string) old($name, $value) === (string) $id)>{{ $text }}</option>@endforeach
</select>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
