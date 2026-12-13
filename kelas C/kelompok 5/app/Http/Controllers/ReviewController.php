<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(Request $request, $recipeId)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->withErrors(['email' => 'Silakan login untuk memberi ulasan.']);
        }

        Recipe::findOrFail($recipeId);

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        Review::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'recipe_id' => $recipeId,
            ],
            [
                'rating' => $request->rating,
                'comment' => trim($request->comment),
            ]
        );

        return back()->with('success', 'Terima kasih! Rating & ulasan Anda berhasil disimpan.');
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $review = Review::findOrFail($id);
        if (Auth::user()->role !== 'admin' && (int) $review->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $review->delete();
        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}