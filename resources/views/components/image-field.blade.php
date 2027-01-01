@props(['label', 'model' => null, 'hint' => null, 'round' => false])

{{-- Picture with a preview. app.js shrinks it before it is sent --}}
@php($url = $model?->imageUrl())
<div data-image-field class="flex flex-wrap items-center gap-4">
    <img data-image-preview src="{{ $url }}" alt="{{ __('Preview') }}" @class(['size-20 shrink-0 bg-tint ring-1 ring-gray-200', 'rounded-full object-cover' => $round, 'rounded-xl object-contain p-1' => ! $round, 'hidden' => ! $url])>
    <div class="min-w-0 flex-1 basis-56">
        <label for="image" class="label">{{ $label }}</label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="file-input" aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}" aria-describedby="image-hint">
        <p id="image-hint" class="mt-1.5 text-sm text-gray-500">{{ $hint ?? __('Optional. JPG, PNG or WebP.') }}</p>
        <p data-image-error data-message="{{ __('This file can\'t be read as a picture. Choose a JPG, PNG or WebP.') }}" class="mt-1.5 hidden text-sm text-danger" role="alert"></p>
        @error('image')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
        @if ($url)
            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="remove_image" value="1" class="size-5 rounded border-gray-300 text-brand-600 not-checked:bg-surface">{{ __('Remove the current picture') }}</label>
        @endif
    </div>
</div>
