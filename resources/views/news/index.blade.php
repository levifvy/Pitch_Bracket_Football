@extends('layouts.plantilla')

@section('title', 'News')

@section('content')
    <x-page-header title="Latest football news" />

    @if ($news->isEmpty())
        <x-empty-state title="No news yet">New stories will show up here as soon as they are published.</x-empty-state>
    @else
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($news as $item)
                <li>
                    <a href="{{ route('news.show', $item->id) }}" class="card group flex h-full flex-col overflow-hidden transition-shadow hover:shadow-md">
                        <img src="{{ $item->image_url ?: asset('img/cancha6.jpg') }}" alt="" class="aspect-video w-full bg-brand-100 object-cover" loading="lazy">
                        <div class="flex flex-1 flex-col p-5">
                            <h2 class="text-lg leading-snug font-semibold group-hover:text-brand-700">{{ $item->title }}</h2>
                            <p class="mt-2 text-sm text-gray-700">{{ Str::limit($item->content, 140) }}</p>
                            <p class="mt-auto pt-4 text-xs text-gray-600">{{ $item->source }}, {{ $item->published_at ? \Carbon\Carbon::parse($item->published_at)->format('j M Y') : 'date not available' }}</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $news->links() }}</div>
    @endif
@endsection
