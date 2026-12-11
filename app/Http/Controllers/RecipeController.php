<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));
        $filter = $request->query('filter', 'all');

        $query = Recipe::with('category')->orderByDesc('id');

        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($filter === 'free') {
            $query->where('is_premium', 0);
        } elseif ($filter === 'premium') {
            $query->where('is_premium', 1);
        } elseif ($filter !== 'all') {
            $query->whereHas('category', fn($q) => $q->where('slug', $filter));
        }

        $recipes = $query->get();
        return view('home.index', compact('recipes', 'search', 'filter'));
    }

    public function show($id)
    {
        $recipe = Recipe::with(['category', 'author'])->findOrFail($id);

        $hasFullAccess = true;
        if ((int)$recipe->is_premium === 1) {
            $role = Auth::check() ? Auth::user()->role : 'guest';
            $hasFullAccess = in_array($role, ['member_premium', 'admin'], true);
        }

        return view('recipes.detail', compact('recipe', 'hasFullAccess'));
    }
}