<?php

namespace App\Http\Controllers;

use App\Models\Team;

class HomeController extends Controller
{
    public function __invoke(){
        $topTeams = Team::with('category')->ranked()->take(5)->get();

        return view('home', compact('topTeams'));
    }
}
