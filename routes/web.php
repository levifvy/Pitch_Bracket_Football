<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChampionshipTeamController;
use App\Http\Controllers\ContactUsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameClockController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameEventController;
use App\Http\Controllers\GameForfeitController;
use App\Http\Controllers\GamePenaltiesController;
use App\Http\Controllers\GameResultController;
use App\Http\Controllers\GameScreenController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TiebreakController;
use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('search', SearchController::class)->name('search');
Route::post('locale', LocaleController::class)->name('locale');

Route::get('dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// Crear, editar y borrar requiere iniciar sesión. Además, los controladores comprueban con el
// permiso "manage" (AuthServiceProvider) que el usuario puede gestionar cada cosa
Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('teams', TeamController::class)->except(['index', 'show']);
    Route::get('results/players', [ResultController::class, 'players'])->name('results.players');
    Route::resource('results', ResultController::class)->except(['index', 'show']);
    Route::get('results/{result}/delete', [ResultController::class, 'delete'])->name('results.delete');
    Route::resource('games', GameController::class);
    Route::put('games/{game}/result', [GameResultController::class, 'update'])->name('games.result.update');
    Route::delete('games/{game}/result', [GameResultController::class, 'destroy'])->name('games.result.destroy');
    Route::post('games/{game}/clock', GameClockController::class)->name('games.clock');
    Route::post('games/{game}/forfeit', GameForfeitController::class)->name('games.forfeit');
    Route::post('games/{game}/events', [GameEventController::class, 'store'])->name('games.events.store');
    Route::patch('games/{game}/events/{event}', [GameEventController::class, 'update'])->scopeBindings()->name('games.events.update');
    Route::delete('games/{game}/events/{event}', [GameEventController::class, 'destroy'])->scopeBindings()->name('games.events.destroy');
    Route::resource('events', TournamentController::class)->parameters(['events' => 'tournament']);
    Route::get('events/{tournament}/championships/create', [TournamentController::class, 'createChampionship'])->name('events.championships.create');
    Route::post('events/{tournament}/championships', [TournamentController::class, 'storeChampionship'])->name('events.championships.store');
    Route::post('events/{tournament}/simulate', [TournamentController::class, 'simulate'])->name('events.simulate');
    Route::delete('events/{tournament}/results', [TournamentController::class, 'reset'])->name('events.reset');
    Route::post('games/{game}/penalties', GamePenaltiesController::class)->name('games.penalties');
    Route::post('championships/{category}/tiebreak', [TiebreakController::class, 'store'])->name('championships.tiebreak');
    Route::post('championships/{category}/lots', [TiebreakController::class, 'drawLots'])->name('championships.lots');
    Route::post('championships/{category}/teams', [ChampionshipTeamController::class, 'store'])->name('championships.teams.store');
    Route::delete('championships/{category}/teams/{team}', [ChampionshipTeamController::class, 'destroy'])->withoutScopedBindings()->name('championships.teams.destroy');
    Route::post('teams/{team}/championships', [ChampionshipTeamController::class, 'enterTeam'])->name('teams.championships.store');
    Route::resource('categories', CategoryController::class);
    Route::resource('players', PlayerController::class);
    Route::get('players/{player}/image', [ImageController::class, 'player'])->name('players.image');
});

// Consulta pública de equipos y clasificación
Route::redirect('all', 'teams')->name('all');
Route::resource('teams', TeamController::class)->only(['index', 'show']);
Route::get('teams/{team}/image', [ImageController::class, 'team'])->name('teams.image');
Route::get('results/list', [ResultController::class, 'list'])->name('results.list');
Route::get('results/categories', [ResultController::class, 'categories'])->name('results.categories');
Route::resource('results', ResultController::class)->only(['index', 'show']);

// La pantalla para el público no pide cuenta, pero solo se abre con su enlace firmado (Scoreboard::url)
Route::middleware('signed:relative')->group(function () {
    Route::get('games/{game}/screen', [GameScreenController::class, 'show'])->name('games.screen');
    Route::get('games/{game}/screen/data', [GameScreenController::class, 'data'])->name('games.screen.data');
});

Route::get('contactUs', [ContactUsController::class, 'index'])->name('contactUs.index');
Route::post('contactUs', [ContactUsController::class, 'store'])->middleware('throttle:5,1')->name('contactUs.store');

Route::view('sites', 'sites')->name('sites');
Route::view('about', 'about')->name('about');
Route::view('rules', 'rules')->name('rules');

require __DIR__.'/auth.php';
