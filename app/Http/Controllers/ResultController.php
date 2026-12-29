<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Team;
use App\Models\Category;
use App\Models\Result;
use App\Http\Requests\Storeteam;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResultController extends Controller
{
    /**
     * Display a listing of the results.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $teams = Team::orderBy('score', 'desc')->get();
    
        return view('results.index', compact('teams'));
    }

    
    /**
     * Display every individual result, newest first.
     */
    public function list()
    {
        $results = Result::with(['team', 'category'])->latest('id')->paginate(20);

        return view('results.list', compact('results'));
    }

    /**
     * Show the form for creating a new result.
     */
    public function create()
    {
        $categories = Category::all();
        $teams = Team::with('category')->get();

        return view('results.create', compact('categories', 'teams'));
    }

    /**
     * Store a newly created result in storage.
     */
    public function store(Request $request)
    {
        $result = new Result($this->validateResult($request));
        $result->score = $this->calculateScore($result);
        $result->save();

        return redirect()->route('results.show', $result)->with('success', 'Result created successfully');
    }

    /**
     * Display the specified result.
     *
     * @param  \App\Models\Result  $result
     * @return \Illuminate\Http\Response
     */
    public function show(Result $result)
    {
        $categories = Category::all();
        $teams = Team::all();
        return view('results.show', compact('result', 'teams', 'categories'));
    }

    /**
     * Show the form for editing the specified result.
     *
     * @param  \App\Models\Result  $result
     * @return \Illuminate\Http\Response
     */
    public function edit(Result $result)
    {
        $categories = Category::all();
        $teams = Team::with('category')->get();
        return view('results.edit', compact('result', 'teams', 'categories'));
    }

    /**
     * Update the specified result in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Result  $result
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Result $result)
    {
        $result->fill($this->validateResult($request));
        $result->score = $this->calculateScore($result);
        $result->save();

        return redirect()->route('results.show', $result)->with('success', 'Results updated successfully');
    }

    /**
     * Ask for confirmation before removing the specified result.
     */
    public function delete(Result $result)
    {
        return view('results.delete', compact('result'));
    }

    /**
     * Remove the specified result from storage.
     */
    public function destroy(Result $result)
    {
        $result->delete();

        return redirect()->route('results.list')->with('success', 'Result deleted successfully');
    }

    private function validateResult(Request $request): array
    {
        return $request->validate([
            'category_id' => 'required|exists:categories,id',
            // The team must belong to the selected category
            'team_id' => [
                'required',
                Rule::exists('teams', 'id')->where('category_id', $request->input('category_id')),
            ],
            'goals' => 'required|integer|min:0',
            'fouls_commited' => 'required|integer|min:0',
            'fouls_received' => 'required|integer|min:0',
            'red_cards' => 'required|integer|min:0',
            'yellow_cards' => 'required|integer|min:0',
        ]);
    }

    /**
     * Same formula as TeamController::calculateScore.
     */
    private function calculateScore(Result $result): int
    {
        return ($result->goals * 5) - ($result->fouls_commited * 2) - ($result->red_cards * 4) - ($result->yellow_cards * 3) + ($result->match_results * 10);
    }
}
