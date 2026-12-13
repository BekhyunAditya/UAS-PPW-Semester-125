<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecipeController extends Controller
{
    public function index(Request $request)
{
    $filter = $request->query('filter', 'all');
    $search = $request->query('search');
    $categories = \App\Models\Category::orderBy('id')->get();

    $query = Recipe::with(['category', 'author'])->orderByDesc('id');

    if ($filter !== 'all') {
        $query->whereHas('category', function ($q) use ($filter) {
            $q->where('id', $filter)
              ->orWhereRaw('LOWER(name) = ?', [strtolower($filter)]);
        });
    }

    if (!empty($search)) {
        $query->where('title', 'like', '%' . $search . '%');
    }

    $recipes = $query->get();

    return view('home.index', compact('recipes', 'filter', 'categories'));
}

    public function show($id)
    {
        $recipe = Recipe::with(['category', 'author'])->findOrFail($id);

        $user = Auth::user();
        $isPremiumUser = $user && in_array($user->role, ['member_premium', 'admin']);
        $hasFullAccess = !$recipe->is_premium || $isPremiumUser;

        return view('recipes.detail', compact('recipe', 'hasFullAccess'));
    }
}