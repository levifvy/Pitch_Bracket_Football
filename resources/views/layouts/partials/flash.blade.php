@if ($error = session('error'))
    <div class="shell pt-6">
        <p class="rounded-lg border border-danger/40 bg-danger-tint px-4 py-3 text-sm font-medium text-danger" role="alert">{{ $error }}</p>
    </div>
@endif
@if ($flash = session('success') ?? session('info'))
    <div class="shell pt-6" x-data="{ show: true }" x-show="show">
        <div class="flex items-center gap-3 rounded-lg border border-success/40 bg-success-tint py-2 pr-2 pl-4 text-sm font-medium text-success" role="status">
            <x-icon name="check" />
            <p class="flex-1">{{ Str::ucfirst($flash) }}</p>
            <button type="button" class="inline-flex size-9 items-center justify-center rounded-lg hover:bg-black/5" @click="show = false" aria-label="{{ __('Dismiss') }}"><x-icon name="close" class="size-4" /></button>
        </div>
    </div>
@endif
