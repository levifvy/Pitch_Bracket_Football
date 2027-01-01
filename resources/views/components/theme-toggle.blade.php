<button type="button" data-theme-toggle {{ $attributes->merge(['class' => 'inline-flex size-10 shrink-0 items-center justify-center rounded-lg hover:bg-white/10']) }} title="{{ __('Light or dark theme') }}" aria-label="{{ __('Switch between light and dark theme') }}">
    <x-icon name="moon" class="dark:hidden" />
    <x-icon name="sun" class="hidden dark:block" />
</button>
