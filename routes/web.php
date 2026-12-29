<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use App\Models\User;

use App\Http\Controllers\ContactUsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\TeamListController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

/*Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');*/



/*Route::get('/dashboard', [DashboardController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard'); */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

});

Route::get('/', HomeController::class)->name('home');

// Crear, editar y borrar requiere iniciar sesión
Route::middleware('auth')->group(function () {
    Route::resource('teams', TeamController::class)->except(['index', 'show']);
    Route::post('teams/results', [TeamController::class, 'storeResults'])->name('teams.storeResults');
    Route::resource('results', ResultController::class)->except(['index', 'show']);
    Route::get('results/{result}/delete', [ResultController::class, 'delete'])->name('results.delete');
    Route::resource('games', GameController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('players', PlayerController::class);
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{id}', [NewsController::class, 'show'])->name('news.show');
});


// Consulta pública de equipos y clasificación
Route::resource('teams', TeamController::class)->only(['index', 'show']);
Route::get('results/list', [ResultController::class, 'list'])->name('results.list');
Route::resource('results', ResultController::class)->only(['index', 'show']);

Route::get('contactUs', [ContactUsController::class,'index'])->name('contactUs.index');
Route::post('contactUs', [ContactUsController::class,'store'])->name('contactUs.store');
Route::get('all', [TeamListController::class,'all'])->name('all');

Route::view('sites','sites')->name('sites');
Route::view('about','about')->name('about');
Route::view('rules','rules')->name('rules');


require __DIR__.'/auth.php';
