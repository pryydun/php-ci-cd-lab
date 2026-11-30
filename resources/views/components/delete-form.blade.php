@props(['action'])
<form action="{{ $action }}" method="POST" class="d-inline" onsubmit="return confirm('Підтвердити видалення або архівування запису?');">
@csrf @method('DELETE')
<button class="btn btn-sm btn-outline-danger">Видалити</button>
</form>
