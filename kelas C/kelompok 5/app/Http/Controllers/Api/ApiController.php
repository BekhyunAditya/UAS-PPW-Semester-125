<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ApiController extends Controller
{
    private function makeToken(User $user): string
    {
        $payload = base64_encode(json_encode([
            'uid' => $user->id,
            'exp' => now()->addDays(7)->timestamp,
        ]));
        $sig = hash_hmac('sha256', $payload, config('app.key'));
        return $payload . '.' . $sig;
    }

    private function authUser(Request $request): ?User
    {
        $header = $request->header('Authorization', '');
        if (!str_starts_with($header, 'Bearer ')) {
            return null;
        }
        $token = substr($header, 7);
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        [$payload, $sig] = $parts;
        if (!hash_equals(hash_hmac('sha256', $payload, config('app.key')), $sig)) {
            return null;
        }
        $data = json_decode(base64_decode($payload), true);
        if (!$data || ($data['exp'] ?? 0) < time()) {
            return null;
        }
        return User::find($data['uid']);
    }

    private function isVip(User $user): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        return $user->role === 'member_premium'
            && $user->premium_expired_at
            && strtotime($user->premium_expired_at) > time();
    }

    // 1. POST /api/auth/register
    public function register(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        if ($v->fails()) {
            return response()->json(['status' => 'error', 'errors' => $v->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'member_free',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi berhasil.',
            'data' => $user,
        ], 201);
    }

    // 2. POST /api/auth/login
    public function login(Request $request)
    {
        $v = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            return response()->json(['status' => 'error', 'errors' => $v->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['status' => 'error', 'message' => 'Email atau password salah.'], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'token_type' => 'Bearer',
            'access_token' => $this->makeToken($user),
            'user' => $user,
        ], 200);
    }

    // 3. POST /api/auth/logout
    public function logout(Request $request)
    {
        if (!$this->authUser($request)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil.',
        ], 200);
    }

    // 4. GET /api/user/profile
    public function profile(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_vip_active' => $this->isVip($user),
                'premium_expired_at' => $user->premium_expired_at,
            ],
        ], 200);
    }

    // 5. GET /api/categories
    public function categories()
    {
        return response()->json([
            'status' => 'success',
            'data' => Category::withCount('recipes')->orderBy('id')->get(),
        ], 200);
    }

    // 6. GET /api/recipes
    public function recipes(Request $request)
    {
        $query = Recipe::with(['category', 'author:id,name'])->orderByDesc('id');

        if ($request->filled('category')) {
            $cat = $request->category;
            $query->whereHas('category', function ($q) use ($cat) {
                $q->where('id', $cat)->orWhere('slug', $cat);
            });
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $recipes = $query->get()->map(function ($r) {
            $r->ingredients = json_decode($r->ingredients, true) ?: [];
            $r->average_rating = round((float) Review::where('recipe_id', $r->id)->avg('rating'), 1);
            return $r;
        });

        return response()->json([
            'status' => 'success',
            'total' => $recipes->count(),
            'data' => $recipes,
        ], 200);
    }

    // 7. GET /api/recipes/{id}
    public function showRecipe(Request $request, $id)
    {
        $recipe = Recipe::with(['category', 'author:id,name'])->find($id);
        if (!$recipe) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        $user = $this->authUser($request);
        $canWatch = !$recipe->is_premium || ($user && $this->isVip($user));

        $data = $recipe->toArray();
        $data['ingredients'] = json_decode($recipe->ingredients, true) ?: [];
        $data['has_video_access'] = $canWatch;
        if (!$canWatch) {
            $data['video_url'] = null;
            $data['lock_message'] = 'Upgrade ke Member Premium untuk mengakses video tutorial.';
        }

        return response()->json(['status' => 'success', 'data' => $data], 200);
    }

    // 8. POST /api/recipes
    public function storeRecipe(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        $v = Validator::make($request->all(), [
            'title' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'cooking_time_minutes' => 'required|integer|min:1',
            'servings' => 'required',
            'ingredients' => 'required|array|min:1',
            'instructions' => 'required|string',
            'video_url' => 'nullable|string|max:255',
            'is_premium' => 'nullable|boolean',
        ]);

        if ($v->fails()) {
            return response()->json(['status' => 'error', 'errors' => $v->errors()], 422);
        }

        $recipe = Recipe::create([
            'author_id' => $user->id,
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'cooking_time_minutes' => $request->cooking_time_minutes,
            'servings' => $request->servings,
            'ingredients' => json_encode(array_values($request->ingredients)),
            'instructions' => $request->instructions,
            'video_url' => $request->video_url,
            'is_premium' => $request->boolean('is_premium') ? 1 : 0,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Resep berhasil dibuat.',
            'data' => $recipe,
        ], 201);
    }

    // 9. PUT /api/recipes/{id}
    public function updateRecipe(Request $request, $id)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        $recipe = Recipe::find($id);
        if (!$recipe) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        if ($user->role !== 'admin' && (int) $recipe->author_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden. Bukan pemilik resep.'], 403);
        }

        $updateData = $request->only([
            'title', 'category_id', 'description', 'cooking_time_minutes',
            'servings', 'instructions', 'video_url',
        ]);
        if ($request->has('ingredients') && is_array($request->ingredients)) {
            $updateData['ingredients'] = json_encode(array_values($request->ingredients));
        }
        if ($request->has('is_premium')) {
            $updateData['is_premium'] = $request->boolean('is_premium') ? 1 : 0;
        }

        $recipe->update($updateData);

        return response()->json([
            'status' => 'success',
            'message' => 'Resep berhasil diperbarui.',
            'data' => $recipe->fresh(),
        ], 200);
    }

    // 10. DELETE /api/recipes/{id}
    public function destroyRecipe(Request $request, $id)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        $recipe = Recipe::find($id);
        if (!$recipe) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        if ($user->role !== 'admin' && (int) $recipe->author_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden. Bukan pemilik resep.'], 403);
        }

        $recipe->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Resep berhasil dihapus.',
        ], 200);
    }

    // 11. GET /api/membership/plans
    public function plans()
    {
        return response()->json([
            'status' => 'success',
            'data' => SubscriptionPlan::orderBy('price')->get(),
        ], 200);
    }

    // 12. POST /api/membership/subscribe
    public function subscribe(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        $v = Validator::make($request->all(), [
            'plan_id' => 'required|exists:subscription_plans,id',
            'payment_proof_url' => 'nullable|string|max:255',
        ]);

        if ($v->fails()) {
            return response()->json(['status' => 'error', 'errors' => $v->errors()], 422);
        }

        $plan = SubscriptionPlan::findOrFail($request->plan_id);
        $proof = $request->input('payment_proof_url', 'uploads/proofs/api_proof.jpg');
        if ($request->hasFile('payment_proof')) {
            $path = $request->file('payment_proof')->store('proofs', 'public');
            $proof = 'storage/' . $path;
        }

        $trx = Transaction::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'payment_proof_url' => $proof,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan membership berhasil dikirim (Status: pending).',
            'data' => $trx,
        ], 201);
    }

    // 13. PUT /api/admin/transactions/{id}/approve
    public function approveTransaction(Request $request, $id)
    {
        $admin = $this->authUser($request);
        if (!$admin || $admin->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden. Khusus Admin.'], 403);
        }

        $trx = Transaction::with(['user', 'plan'])->find($id);
        if (!$trx) {
            return response()->json(['status' => 'error', 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        $trx->update([
            'status' => 'approved',
            'verified_by' => $admin->id,
        ]);

        $expiredAt = Carbon::now()->addDays($trx->plan->duration_days);
        $trx->user->update([
            'role' => 'member_premium',
            'premium_expired_at' => $expiredAt,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi disetujui. Status user otomatis menjadi member_premium.',
            'data' => $trx->fresh(['user', 'plan']),
        ], 200);
    }

    // 14. PUT /api/admin/transactions/{id}/reject
    public function rejectTransaction(Request $request, $id)
    {
        $admin = $this->authUser($request);
        if (!$admin || $admin->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden. Khusus Admin.'], 403);
        }

        $trx = Transaction::find($id);
        if (!$trx) {
            return response()->json(['status' => 'error', 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        $trx->update([
            'status' => 'rejected',
            'rejection_note' => $request->input('rejection_note', 'Bukti pembayaran tidak valid.'),
            'verified_by' => $admin->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi ditolak.',
            'data' => $trx->fresh(),
        ], 200);
    }

    // 15. GET /api/bookmarks
    public function bookmarks(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'status' => 'success',
            'data' => $user->bookmarkedRecipes()->with('category')->get(),
        ], 200);
    }

    // 16. POST /api/bookmarks/{recipeId}
    public function toggleBookmark(Request $request, $recipeId)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        if (!Recipe::find($recipeId)) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        $existing = Bookmark::where('user_id', $user->id)->where('recipe_id', $recipeId)->first();
        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'success', 'bookmarked' => false, 'message' => 'Bookmark dihapus.'], 200);
        }

        Bookmark::create(['user_id' => $user->id, 'recipe_id' => $recipeId]);
        return response()->json(['status' => 'success', 'bookmarked' => true, 'message' => 'Resep disimpan ke favorit.'], 201);
    }

    // 17. GET /api/recipes/{id}/reviews
    public function reviews($id)
    {
        if (!Recipe::find($id)) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        // $reviews = Review::with('user:id,name')->where('recipe_id', $id)->orderByDesc('id')->get();
        return response()->json([
            'status' => 'success',
            'average_rating' => round((float) $reviews->avg('rating'), 1),
            'total_reviews' => $reviews->count(),
            'data' => $reviews,
        ], 200);
    }

    // 18. POST /api/recipes/{id}/reviews
    public function storeReview(Request $request, $id)
    {
        $user = $this->authUser($request);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        if (!Recipe::find($id)) {
            return response()->json(['status' => 'error', 'message' => 'Resep tidak ditemukan.'], 404);
        }

        $v = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        if ($v->fails()) {
            return response()->json(['status' => 'error', 'errors' => $v->errors()], 422);
        }

        $review = Review::updateOrCreate(
            ['user_id' => $user->id, 'recipe_id' => $id],
            ['rating' => $request->rating, 'comment' => trim($request->comment)]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil disimpan.',
            'data' => $review->load('user:id,name'),
        ], 201);
    }
}