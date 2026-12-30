<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\Tournament;

class HomeController extends Controller
{
    public function __invoke(){
        $topTeams = Team::with('category')->outsideEvents()->ranked()->take(5)->get();

        $tournaments = Tournament::withProgress()->latest('id')->take(3)->get();

        return view('home', compact('topTeams', 'tournaments'));
    }
}
