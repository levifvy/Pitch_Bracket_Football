<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::outsideEvents()->withCount(['teams', 'games'])->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $category = Category::createFor($request->user(), $this->validated($request));

        return redirect()->route('categories.show', $category)->with('success', __('Category created successfully.'));
    }

    public function show(Category $category)
    {
        $teams = $category->table();

        return view('categories.show', compact('category', 'teams'));
    }

    public function edit(Category $category)
    {
        Gate::authorize('manage', $category);

        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        Gate::authorize('manage', $category);
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.show', $category)->with('success', __('Category updated successfully.'));
    }

    public function destroy(Request $request, Category $category)
    {
        Gate::authorize('manage', $category);

        // Deleting a category deletes its teams, and those may belong to someone else
        $user = $request->user();
        $othersTeams = $category->teams()->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $user->id))->exists();
        if (! $user->is_admin && $othersTeams) {
            return back()->with('error', __('This category has teams registered by other people, so only an administrator can delete it.'));
        }

        // They may have entered championships too. Those of a championship move to the others instead
        if (! $category->tournament_id && Team::playForOthers($category->teams()->pluck('id')->all(), $user)) {
            return back()->with('error', __('Some of its teams have games that somebody else organises, so only an administrator can delete it.'));
        }

        DB::transaction(fn () => $category->delete());

        return redirect()->route('categories.index')->with('success', __('Category deleted successfully.'));
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($category)],
        ]);
    }
}
