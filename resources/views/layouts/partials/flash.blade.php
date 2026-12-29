@if ($flash = session('success') ?? session('info'))
    <div class="shell pt-6" x-data="{ show: true }" x-show="show">
        <div class="flex items-center gap-3 rounded-lg border border-pitch-300 bg-pitch-50 py-2 pr-2 pl-4 text-sm font-medium text-pitch-700" role="status">
            <x-icon name="check" />
            <p class="flex-1">{{ Str::ucfirst($flash) }}</p>
            <button type="button" class="inline-flex size-9 items-center justify-center rounded-lg hover:bg-pitch-100" @click="show = false" aria-label="Dismiss"><x-icon name="close" class="size-4" /></button>
        </div>
    </div>
@endif
