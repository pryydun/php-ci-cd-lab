<form method="GET" action="{{ route('catalog.index') }}" class="row g-2 mb-3">
<div class="col-sm"><label for="filter_category" class="form-label">Категорія</label><select id="filter_category" name="category_id" class="form-select"><option value="">Усі категорії</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>@endforeach</select></div>
@foreach([ 'size' => 'Розмір', 'color' => 'Колір', 'min_price' => 'Ціна від', 'max_price' => 'Ціна до'] as $name => $label)
<div class="col-sm"><label for="filter_{{ $name }}" class="form-label">{{ $label }}</label><input id="filter_{{ $name }}" name="{{ $name }}" value="{{ request($name) }}" class="form-control"></div>
@endforeach
<div class="col-sm-auto align-self-end"><button class="btn btn-primary">Знайти</button> <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Скинути</a></div>
</form>
