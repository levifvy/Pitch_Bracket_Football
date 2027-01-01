@extends('layouts.plantilla')

@section('title', __('Contact'))

@section('content')
    <x-page-header :title="__('Contact us')" :description="__('Questions about the league, or looking for a team? Leave us your message.')" />

    <div class="grid gap-8 lg:grid-cols-2">
        <form action="{{ route('contactUs.store') }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @csrf
            <x-field name="name" :label="__('Full name')" required autocomplete="name" />
            <x-field name="email" :label="__('Email address')" type="email" required autocomplete="email" />
            <x-field name="subject" :label="__('Subject')" required />
            <x-field name="message" :label="__('Message')" type="textarea" required />
            <button type="submit" class="btn btn-primary w-full sm:w-auto">{{ __('Send message') }}</button>
        </form>

        <section class="card flex flex-col overflow-hidden">
            <div class="p-6">
                <h2 class="display text-2xl text-heading">{{ __('Find our office') }}</h2>
                <p class="mt-1 text-gray-700">Instituto público Puig Castellar, Santa Coloma de Gramenet, Barcelona</p>
            </div>
            {{-- isolate keeps Leaflet's layers under the sticky header --}}
            <div id="school-map" class="isolate min-h-80 flex-1 bg-gray-100"></div>
        </section>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const office = [41.4554767, 2.2015741];
        const map = L.map('school-map', { scrollWheelZoom: false }).setView(office, 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        L.marker(office).addTo(map).bindPopup('Instituto público Puig Castellar');
    </script>
@endsection
