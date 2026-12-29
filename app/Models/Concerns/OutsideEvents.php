<?php

namespace App\Models\Concerns;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/**
 * Events have their own tables, so what belongs to them stays out of the lists and rankings of the league.
 */
trait OutsideEvents
{
    public function scopeOutsideEvents(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('category_id'), Category::outsideEvents()->select('id'));
    }
}
