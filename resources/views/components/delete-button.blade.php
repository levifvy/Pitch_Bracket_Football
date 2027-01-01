@props(['action', 'message', 'label' => null, 'icon' => false])

@php($label ??= __('Delete'))
<form action="{{ $action }}" method="POST" data-confirm="{{ $message }}">
    @csrf
    @method('DELETE')
    @if ($icon)
        <button type="submit" class="btn-icon btn-icon-danger" title="{{ $label }}" aria-label="{{ $label }}"><x-icon name="trash" /></button>
    @else
        <button type="submit" class="btn btn-secondary text-danger hover:bg-danger-tint">{{ $label }}</button>
    @endif
</form>
