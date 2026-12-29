# Pitch_Bracket_Football

Web application for organising football events: categories, teams, players, games and results. Built with Laravel 13, Tailwind CSS and Alpine.js.

## What it does

- **Games:** schedule them by category, see them as a grid or as a list, and save the result with a live scoreboard and the statistics of each player.
- **Results:** overall, by category, by team and by player. Scores are always calculated from the saved results.
- **Search:** teams, players, games, categories and news from the top bar.
- **Light and dark theme.**

## Who can do what

- Whoever creates a **category** organises it: only they schedule its games and save its results.
- Whoever registers a **team** manages it and its players.
- **Administrators** manage everything, including records without a creator.

To make a registered user an administrator (add `--revoke` to undo it):

```
php artisan user:admin someone@example.com
```

## Installation

Requires PHP 8.4 or later and Composer.

```
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

`.env.example` is set up for MySQL. For SQLite, set `DB_CONNECTION=sqlite`, remove `DB_DATABASE` and create an empty `database/database.sqlite`.

The compiled styles are in the repository. Node is only needed to change them (`npm ci` and `npm run build`).

## Tests

```
php vendor/bin/phpunit
```
