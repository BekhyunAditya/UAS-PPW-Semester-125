<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Recipe;
use Illuminate\Support\Facades\Auth;

class BookmarkController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            $recipes = collect();
            return view('bookmarks.index', compact('recipes'));
        }

        $recipes = Auth::user()->bookmarkedRecipes()->with('category')->get();
        return view('bookmarks.index', compact('recipes'));
    }

    public function toggle($recipeId)
    {
        if (!Auth::check()) {
            return back()->with('login_required', 'Anda harus login terlebih dahulu untuk menyimpan resep favorit.');
        }

        Recipe::findOrFail($recipeId);

        $existing = Bookmark::where('user_id', Auth::id())
            ->where('recipe_id', $recipeId)
            ->first();

        if ($existing) {
            $existing->delete();
            return back()->with('success', 'Resep dihapus dari daftar tersimpan.');
        }

        Bookmark::create([
            'user_id' => Auth::id(),
            'recipe_id' => $recipeId,
        ]);

        return back()->with('success', 'Resep berhasil disimpan ke daftar favorit!');
    }
}