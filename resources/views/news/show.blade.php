@extends('layouts.plantilla')

@section('title', $newsItem->title)

@section('content')
    <article class="mx-auto max-w-3xl">
        <x-page-header :title="$newsItem->title" :description="$newsItem->source . ($newsItem->published_at ? ', ' . $newsItem->published_at->format('j M Y, H:i') : '')" :back="route('news.index')" back-label="News" />
        @if ($newsItem->image_url)
            <img src="{{ $newsItem->image_url }}" alt="" class="mb-8 aspect-video w-full rounded-xl object-cover">
        @endif
        <div class="max-w-prose text-lg leading-relaxed text-gray-800">{!! nl2br(e($newsItem->content)) !!}</div>
    </article>
@endsection
