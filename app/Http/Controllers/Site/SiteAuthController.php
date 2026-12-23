<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\CustomerResetPassword;
use App\Services\Bookings\CustomerDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Website customer accounts (JSON). A customer is a users row with no role (CustomerDirectory::isCustomer).
 * A customer can never open the admin: CheckPermission refuses anyone without a role. Staff cannot sign in here.
 * A guest who booked without an account has an inactive row: they claim it with "forgot password" (email proves ownership).
 */
class SiteAuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return $this->json(['user' => self::publicUser($request->user())]);
    }

    public function register(Request $request): JsonResponse
    {
        $in = $request->validate([
            'name' => ['required', 'string', 'max:140'], 'email' => ['required', 'email:rfc', 'max:190'], 'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);
        $email = Str::lower(trim($in['email']));
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($user) {
            // Same answer for every case, so the page never says which emails have an account.
            if (! CustomerDirectory::isCustomer($user) || $user->is_active || Booking::query()->where('user_id', $user->id)->exists()) {
                return $this->json(['ok' => false, 'code' => 'exists', 'message' => 'This email already has an account or bookings. Use "Forgot password" to set a password.'], 409);
            }
            // A guest row with no bookings: nothing to expose, so it is safe to claim.
            $user->forceFill(['name' => trim(strip_tags($in['name'])), 'phone' => $in['phone'] ?? null, 'password' => $in['password'], 'is_active' => true])->save();
        } else {
            $user = new User(['name' => trim(strip_tags($in['name'])), 'email' => $email, 'phone' => $in['phone'] ?? null, 'password' => $in['password']]);
            $user->forceFill(['role_id' => null, 'is_super' => false, 'is_active' => true])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->json(['ok' => true, 'user' => self::publicUser($user)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $in = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($in['email']))])->first();

        $ok = $user && $user->is_active && CustomerDirectory::isCustomer($user)
            && Auth::attempt(['email' => $user->email, 'password' => $in['password'], 'is_active' => true]);
        if (! $ok) {
            return $this->json(['ok' => false], 401);
        }
        $request->session()->regenerate();

        return $this->json(['ok' => true, 'user' => self::publicUser($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->user() && CustomerDirectory::isCustomer($request->user())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->json(['ok' => true]);
    }

    /** Always answers ok, whether or not the email has an account. */
    public function forgot(Request $request): JsonResponse
    {
        $in = $request->validate(['email' => ['required', 'email']]);
        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($in['email']))])->first();
        if ($user && CustomerDirectory::isCustomer($user)) {
            try {
                $user->notify(new CustomerResetPassword(Password::broker()->createToken($user)));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->json(['ok' => true]);
    }

    public function reset(Request $request): JsonResponse
    {
        $in = $request->validate(['email' => ['required', 'email'], 'token' => ['required', 'string'], 'password' => ['required', 'string', 'min:8', 'max:100']]);
        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($in['email']))])->first();
        if (! $user || ! CustomerDirectory::isCustomer($user)) {
            return $this->json(['ok' => false], 422);
        }
        $status = Password::broker()->reset(
            ['email' => $user->email, 'password' => $in['password'], 'password_confirmation' => $in['password'], 'token' => $in['token']],
            function (User $u, string $password) {
                // The emailed link proves the email is theirs, so a guest row becomes a real, active account.
                $u->forceFill(['password' => $password, 'is_active' => true, 'remember_token' => Str::random(60)])->save();
            }
        );

        return $this->json(['ok' => $status === Password::PASSWORD_RESET], $status === Password::PASSWORD_RESET ? 200 : 422);
    }

    /** @return array<string, mixed>|null */
    public static function publicUser(?User $u): ?array
    {
        return $u && CustomerDirectory::isCustomer($u) ? ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone] : null;
    }

    private function json(array $d, int $status = 200): JsonResponse
    {
        return response()->json($d, $status)->header('Cache-Control', 'no-store');
    }
}
