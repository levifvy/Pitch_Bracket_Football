<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Categories and teams belong to whoever created them. A category's owner runs its games and
        // results, and a team's owner runs its players. Administrators manage everything.
        Gate::define('manage', function (User $user, Model $model) {
            $owned = match (true) {
                $model instanceof Category, $model instanceof Team, $model instanceof Tournament => $model,
                $model instanceof Player => $model->team,
                default => $model->category,
            };

            return $user->is_admin || $owned->user_id === $user->id;
        });

        // Without an organiser nobody else could do it, so any registered user can save the result
        Gate::define('save-result', fn (User $user, Game $game) => $game->category->user_id === null || $user->can('manage', $game));
    }
}
