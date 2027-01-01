<footer class="mt-auto bg-brand-900 bg-night text-brand-100">
    <div class="shell grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white">
                <x-application-logo class="h-9 w-auto" />
                <span class="display text-2xl">{{ config('app.name') }}</span>
            </a>
            <p class="mt-4 max-w-sm text-sm">Barcelona Spain</p>
            <a href="https://maps.app.goo.gl/CrSTnpo3T7UpZZvf6" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-white underline decoration-brand-500 underline-offset-4 hover:decoration-white">{{ __('Open in Google Maps') }}</a>
        </div>
        <nav aria-label="{{ __('Competition') }}">
            <h2 class="text-sm font-semibold text-white">{{ __('Competition') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('results.index') }}" class="hover:text-white">{{ __('Overall results') }}</a></li>
                <li><a href="{{ route('results.categories') }}" class="hover:text-white">{{ __('Results by category') }}</a></li>
                <li><a href="{{ route('results.list') }}" class="hover:text-white">{{ __('Results by team') }}</a></li>
                <li><a href="{{ route('teams.index') }}" class="hover:text-white">{{ __('Teams') }}</a></li>
                <li><a href="{{ route('rules') }}" class="hover:text-white">{{ __('Rules') }}</a></li>
            </ul>
        </nav>
        <nav aria-label="{{ __('Site') }}">
            <h2 class="text-sm font-semibold text-white">{{ __('Site') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('sites') }}" class="hover:text-white">{{ __('Explore') }}</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-white">{{ __('About us') }}</a></li>
                <li><a href="{{ route('contactUs.index') }}" class="hover:text-white">{{ __('Contact') }}</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <p class="shell py-5 text-sm">© {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
    </div>
</footer>
