<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    use HasFactory, Searchable;

    public const SEARCHABLE = ['title'];

    protected $fillable = [
        'title',
        'content',
        'source',
        'url',
        'published_at',
    ];

    protected $casts = ['published_at' => 'datetime'];
}
