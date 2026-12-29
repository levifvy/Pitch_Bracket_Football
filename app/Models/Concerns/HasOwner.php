<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Records created by a user, who can manage them. Without a creator, only administrators can.
 */
trait HasOwner
{
    public static function createFor(User $user, array $attributes): static
    {
        $model = new static($attributes);
        $model->user_id = $user->id;
        $model->save();

        return $model;
    }

    public function scopeManagedBy(Builder $query, User $user): void
    {
        $query->when(! $user->is_admin, fn ($query) => $query->where('user_id', $user->id));
    }
}
