<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Bookings\CustomerDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Continue with Google" for website customers (OAuth 2.0 authorization-code flow, no extra package).
 * Keys come from .env: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET (and optionally GOOGLE_REDIRECT_URI).
 * Only an email that Google says is verified can sign in. Staff accounts can never sign in here.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const INFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->back('unconfigured');
        }
        $state = Str::random(40);
        $request->session()->put('google_oauth', ['state' => $state, 'next' => $this->safeNext((string) $request->query('next'))]);

        return redirect()->away(self::AUTH_URL . '?' . http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $saved = $request->session()->pull('google_oauth');
        if (! $this->configured() || ! is_array($saved)) {
            Log::warning('Google login failed: session lost (open the site with the same address you started from, e.g. always localhost:8000) or keys missing.');

            return $this->back('failed');
        }
        if ($request->query('error')) {
            return $this->back('cancelled');
        }
        if (! hash_equals((string) $saved['state'], (string) $request->query('state')) || ! $request->query('code')) {
            Log::warning('Google login failed: state or code missing in the callback.');

            return $this->back('failed');
        }

        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->callbackUrl(),
                'grant_type' => 'authorization_code',
            ]);
            if (! $token->successful()) {
                // Google's own reason, e.g. invalid_client (wrong secret) or redirect_uri_mismatch. No secrets are logged.
                Log::warning('Google login failed at token step: HTTP ' . $token->status() . ' ' . $token->json('error') . ' - ' . $token->json('error_description')
                    . ' | redirect_uri sent: ' . $this->callbackUrl());
            }
            $access = $token->successful() ? (string) $token->json('access_token') : '';
            $info = $access !== '' ? Http::withToken($access)->timeout(15)->get(self::INFO_URL) : null;
        } catch (\Throwable $e) {
            report($e);
            Log::warning('Google login failed, could not reach Google: ' . $e->getMessage());

            return $this->back('failed');
        }
        if (! $info || ! $info->successful()) {
            Log::warning('Google login failed at profile step' . ($info ? ': HTTP ' . $info->status() : ': no access token.'));

            return $this->back('failed');
        }

        $email = Str::lower(trim((string) $info->json('email')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $info->json('email_verified') !== true) {
            return $this->back('unverified');
        }

        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();
        if ($user && ! CustomerDirectory::isCustomer($user)) {
            return $this->back('staff');   // team members use the admin login
        }
        if (! $user) {
            $name = trim(strip_tags((string) ($info->json('name') ?: Str::before($email, '@'))));
            $user = new User(['name' => Str::limit($name, 140, ''), 'email' => $email, 'password' => Str::random(40)]);
            $user->forceFill(['role_id' => null, 'is_super' => false, 'is_active' => true])->save();
        } elseif (! $user->is_active) {
            // A guest who booked without an account: Google has proven the email is theirs.
            $user->forceFill(['is_active' => true])->save();
        }
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(url($saved['next'] ?: 'dashboard'));
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function callbackUrl(): string
    {
        return (string) (config('services.google.redirect') ?: route('auth.google.callback'));
    }

    /** Same-folder page names only, never an outside address. */
    private function safeNext(string $next): string
    {
        return preg_match('/^[\w\-]+(\?[\w\-=&%.]*)?(#[\w\-]+)?$/', $next) ? $next : 'dashboard';
    }

    private function back(string $reason): RedirectResponse
    {
        return redirect()->to(route('auth') . '?google=' . $reason . '#login');
    }
}
