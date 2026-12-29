<footer class="mt-auto bg-brand-900 bg-night text-brand-100">
    <div class="shell grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white">
                <x-application-logo class="h-9 w-auto" />
                <span class="display text-2xl">{{ config('app.name') }}</span>
            </a>
            <p class="mt-4 max-w-sm text-sm">Instituto público Puig Castellar<br>Santa Coloma de Gramenet, Barcelona</p>
            <a href="https://www.google.com/maps/search/?api=1&query=41.4554767,2.2015741" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-white underline decoration-brand-500 underline-offset-4 hover:decoration-white">Open in Google Maps</a>
        </div>
        <nav aria-label="Competition">
            <h2 class="text-sm font-semibold text-white">Competition</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('results.index') }}" class="hover:text-white">Overall results</a></li>
                <li><a href="{{ route('results.categories') }}" class="hover:text-white">Results by category</a></li>
                <li><a href="{{ route('results.list') }}" class="hover:text-white">Results by team</a></li>
                <li><a href="{{ route('teams.index') }}" class="hover:text-white">Teams</a></li>
                <li><a href="{{ route('rules') }}" class="hover:text-white">Rules</a></li>
            </ul>
        </nav>
        <nav aria-label="Site">
            <h2 class="text-sm font-semibold text-white">Site</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('sites') }}" class="hover:text-white">Explore</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-white">About us</a></li>
                <li><a href="{{ route('contactUs.index') }}" class="hover:text-white">Contact</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <p class="shell py-5 text-sm">© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</footer>
