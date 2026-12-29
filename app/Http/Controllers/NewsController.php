<?php

namespace App\Http\Controllers;

use App\Models\News;

class NewsController extends Controller
{
    public function index()
    {
        return view('news.index', ['news' => News::orderByDesc('published_at')->paginate(12)]);
    }

    public function show(News $news)
    {
        return view('news.show', ['newsItem' => $news]);
    }
}
