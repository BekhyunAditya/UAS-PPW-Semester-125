<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class CreatorController extends Controller
{
    private function authorColumn(): string
    {
        return Schema::hasColumn('recipes', 'author_id') ? 'author_id' : 'user_id';
    }

    private function findOwnedOrAdminRecipe($id): Recipe
    {
        $query = Recipe::where('id', $id);
        if (Auth::user()->role !== 'admin') {
            $query->where($this->authorColumn(), Auth::id());
        }
        return $query->firstOrFail();
    }

    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login')->withErrors(['email' => 'Silakan login terlebih dahulu untuk mengakses Studio Kreator.']);
        }

        $myRecipes = Recipe::with('category')
            ->where($this->authorColumn(), Auth::id())
            ->orderByDesc('id')
            ->get();

        $categories = Category::orderBy('id')->get();

        return view('creator.index', compact('myRecipes', 'categories'));
    }

    public function store(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $request->validate([
            'title' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'cooking_time_minutes' => 'required|integer|min:1',
            'servings' => 'required|string|max:100',
            'ingredients_text' => 'required|string',
            'instructions' => 'required|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'video_file' => 'nullable|mimetypes:video/mp4,video/quicktime|max:204800',
            'video_link' => 'nullable|string|max:255',
        ]);

        $thumbnailPath = null;
        if ($request->hasFile('photo')) {
            if (!file_exists(public_path('uploads/recipes'))) {
                mkdir(public_path('uploads/recipes'), 0777, true);
            }
            $photoName = time() . '_foto_' . preg_replace('/\s+/', '_', $request->file('photo')->getClientOriginalName());
            $request->file('photo')->move(public_path('uploads/recipes'), $photoName);
            $thumbnailPath = 'uploads/recipes/' . $photoName;
        }

        $videoPath = $request->video_link;
        if ($request->hasFile('video_file')) {
            if (!file_exists(public_path('uploads/videos'))) {
                mkdir(public_path('uploads/videos'), 0777, true);
            }
            $videoName = time() . '_video_' . preg_replace('/\s+/', '_', $request->file('video_file')->getClientOriginalName());
            $request->file('video_file')->move(public_path('uploads/videos'), $videoName);
            $videoPath = 'uploads/videos/' . $videoName;
        }

        $ingredientsArray = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $request->ingredients_text))
        ));

        Recipe::create([
            $this->authorColumn() => Auth::id(),
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'cooking_time_minutes' => $request->cooking_time_minutes,
            'servings' => trim($request->servings),
            'ingredients' => json_encode($ingredientsArray),
            'instructions' => $request->instructions,
            'thumbnail_url' => $thumbnailPath,
            'video_url' => $videoPath,
            'is_premium' => $request->has('is_premium') ? 1 : 0,
        ]);

        return redirect()->route('creator.index')->with('success', 'Resep & video kreator berhasil dipublikasikan!');
    }

    public function edit($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $recipe = $this->findOwnedOrAdminRecipe($id);
        $categories = Category::all();
        $ingredientsList = json_decode($recipe->ingredients, true) ?: [];
        $ingredientsText = implode("\n", $ingredientsList);

        return view('creator.edit', compact('recipe', 'categories', 'ingredientsText'));
    }

    public function update(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $recipe = $this->findOwnedOrAdminRecipe($id);

        $request->validate([
            'title' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'cooking_time_minutes' => 'required|integer|min:1',
            'servings' => 'required|string|max:100',
            'ingredients_text' => 'required|string',
            'instructions' => 'required|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'video_file' => 'nullable|mimetypes:video/mp4,video/quicktime|max:204800',
            'video_link' => 'nullable|string|max:255',
        ]);

        $thumbnailPath = $recipe->thumbnail_url;
        if ($request->hasFile('photo')) {
            if (!file_exists(public_path('uploads/recipes'))) {
                mkdir(public_path('uploads/recipes'), 0777, true);
            }
            $photoName = time() . '_foto_' . preg_replace('/\s+/', '_', $request->file('photo')->getClientOriginalName());
            $request->file('photo')->move(public_path('uploads/recipes'), $photoName);
            $thumbnailPath = 'uploads/recipes/' . $photoName;
        }

        $videoPath = $recipe->video_url;
        if ($request->hasFile('video_file')) {
            if (!file_exists(public_path('uploads/videos'))) {
                mkdir(public_path('uploads/videos'), 0777, true);
            }
            $videoName = time() . '_video_' . preg_replace('/\s+/', '_', $request->file('video_file')->getClientOriginalName());
            $request->file('video_file')->move(public_path('uploads/videos'), $videoName);
            $videoPath = 'uploads/videos/' . $videoName;
        } elseif ($request->filled('video_link')) {
            $videoPath = $request->video_link;
        }

        $ingredientsArray = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $request->ingredients_text))
        ));

        $recipe->update([
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'cooking_time_minutes' => $request->cooking_time_minutes,
            'servings' => trim($request->servings),
            'ingredients' => json_encode($ingredientsArray),
            'instructions' => $request->instructions,
            'thumbnail_url' => $thumbnailPath,
            'video_url' => $videoPath,
            'is_premium' => $request->has('is_premium') ? 1 : 0,
        ]);

        $redirectRoute = Auth::user()->role === 'admin' ? 'admin.transactions' : 'creator.index';
        return redirect()->route($redirectRoute)->with('success', 'Resep "' . $recipe->title . '" berhasil diperbarui!');
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $recipe = $this->findOwnedOrAdminRecipe($id);
        $title = $recipe->title;
        $recipe->delete();

        $redirectRoute = Auth::user()->role === 'admin' ? 'admin.transactions' : 'creator.index';
        return redirect()->route($redirectRoute)->with('success', 'Resep "' . $title . '" berhasil dihapus.');
    }
}