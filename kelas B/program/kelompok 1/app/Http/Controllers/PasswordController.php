<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        // Pesan selalu sama; jangan bocorkan keberadaan akun. Jangan simpan token di log produksi.
        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            return response()->json(['message' => 'Layanan reset belum dikonfigurasi. Hubungi Admin.'], 503);
        }
        try {
            Password::sendResetLink($data);
        } catch (\Throwable $e) {
            // Jangan log exception transport karena dapat berisi isi pesan reset.
            Log::warning('Pengiriman tautan reset MATRA gagal. Periksa konfigurasi mail.');
        }

        return response()->json(['message' => 'Jika email terdaftar, tautan reset akan dikirim.']);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'], 'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ]);
        DB::transaction(function () use ($data) {
            $user = User::query()->where('email', $data['email'])->lockForUpdate()->first();
            if (! $user) {
                throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau kedaluwarsa.']);
            }
            $status = Password::reset($data, function (User $user, string $password) {
                $this->replacePassword($user, $password);
                Audit::record('PASSWORD_RESET', 'User', $user->id, null, null, $user);
                event(new PasswordReset($user));
            });
            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau kedaluwarsa.']);
            }
        });
        $this->endSession($request);

        return response()->json(['message' => 'Password berhasil direset. Silakan login kembali.']);
    }

    public function change(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed', 'different:current_password'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Password saat ini tidak benar.']);
            }
            $this->replacePassword($user, $data['password']);
            Password::getRepository()->delete($user);
            Audit::record('PASSWORD_CHANGE', 'User', $user->id, null, null, $user);
        });
        $this->endSession($request);

        return response()->json(['message' => 'Password berhasil diubah. Silakan login kembali.']);
    }

    private function replacePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    private function endSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
