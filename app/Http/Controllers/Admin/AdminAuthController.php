<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Identity\AuditLogger;
use App\Domain\Identity\IranianMobile;
use App\Domain\Identity\Totp;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        try {
            $phone = IranianMobile::normalize($validated['phone']);
        } catch (InvalidArgumentException) {
            $phone = 'invalid';
        }
        $key = 'admin-login:'.hash('sha256', $phone.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => 'تلاش‌های ورود بیش از حد بوده است؛ کمی بعد دوباره تلاش کنید.']);
        }

        $user = User::query()->where('phone', $phone)->first();
        if (! $user || ! $user->is_active || ! $user->can('admin.access') || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            $audit->record('admin.login.failed', $user?->id, $user, ['reason' => 'invalid_credentials_or_access']);
            throw ValidationException::withMessages(['phone' => 'اطلاعات ورود معتبر نیست.']);
        }

        RateLimiter::clear($key);
        Auth::logout();
        $request->session()->regenerate();
        $request->session()->put('admin.pending_user_id', $user->id);
        $request->session()->forget(['admin.totp_setup_secret', 'admin.totp_setup_user_id']);

        if (! $user->totp_enabled_at || ! $user->totp_secret) {
            $secret = app(Totp::class)->newSecret();
            $request->session()->put(['admin.totp_setup_secret' => $secret, 'admin.totp_setup_user_id' => $user->id]);

            return redirect()->route('admin.two-factor.enroll');
        }

        return redirect()->route('admin.two-factor.challenge');
    }

    public function showChallenge(Request $request)
    {
        abort_unless($request->session()->has('admin.pending_user_id'), 404);

        return view('admin.auth.two-factor');
    }

    public function challenge(Request $request, Totp $totp, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:32']]);
        $pendingId = (int) $request->session()->get('admin.pending_user_id');
        $limiterKey = 'admin-mfa:'.hash('sha256', $pendingId.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            throw ValidationException::withMessages(['code' => 'تلاش‌های تأیید بیش از حد بوده است؛ کمی بعد دوباره تلاش کنید.']);
        }

        $user = DB::transaction(function () use ($request, $pendingId, $totp): ?User {
            $user = User::query()->lockForUpdate()->find($pendingId);
            if (! $user || ! $user->is_active || ! $user->can('admin.access') || ! $user->totp_enabled_at || ! $user->totp_secret) {
                return null;
            }
            $code = strtoupper(preg_replace('/[\s-]/', '', (string) $request->input('code')) ?? '');
            $step = $totp->matchingStep($user->totp_secret, $code);
            if ($step !== null && ($user->totp_last_used_step === null || $step > $user->totp_last_used_step)) {
                $user->forceFill(['totp_last_used_step' => $step])->save();

                return $user;
            }

            $codes = $user->recovery_codes ?? [];
            foreach ($codes as $index => $hash) {
                if (Hash::check($code, $hash)) {
                    unset($codes[$index]);
                    $user->forceFill(['recovery_codes' => array_values($codes)])->save();

                    return $user;
                }
            }

            return null;
        });

        if (! $user) {
            RateLimiter::hit($limiterKey, 600);
            $audit->record('admin.mfa.failed', $pendingId, null, ['reason' => 'invalid_or_replayed_code']);
            throw ValidationException::withMessages(['code' => 'کد تأیید معتبر نیست.']);
        }

        RateLimiter::clear($limiterKey);

        return $this->completeLogin($request, $user, $audit);
    }

    public function showEnrollment(Request $request, Totp $totp)
    {
        $user = $this->pendingUser($request);
        abort_unless($user && ! $user->totp_enabled_at && (int) $request->session()->get('admin.totp_setup_user_id') === $user->id, 404);
        $secret = (string) $request->session()->get('admin.totp_setup_secret');

        return view('admin.auth.enroll-two-factor', [
            'secret' => $secret,
            'uri' => $totp->provisioningUri($secret, $user->phone),
        ]);
    }

    public function enroll(Request $request, Totp $totp, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = $this->pendingUser($request);
        $secret = (string) $request->session()->get('admin.totp_setup_secret');
        abort_unless($user && $secret && (int) $request->session()->get('admin.totp_setup_user_id') === $user->id, 404);
        $step = $totp->matchingStep($secret, (string) $request->input('code'));
        if ($step === null) {
            throw ValidationException::withMessages(['code' => 'کد تولیدشده معتبر نیست.']);
        }

        $recoveryCodes = $totp->recoveryCodes();
        $user->forceFill([
            'totp_secret' => $secret,
            'totp_enabled_at' => now(),
            'totp_last_used_step' => $step,
            'recovery_codes' => array_map(fn (string $code) => Hash::make($code), $recoveryCodes),
        ])->save();
        $audit->record('admin.mfa.enabled', $user->id, $user);

        $request->session()->put('admin.recovery_codes_once', $recoveryCodes);

        return $this->completeLogin($request, $user, $audit, false);
    }

    public function recoveryCodes(Request $request)
    {
        $codes = $request->session()->pull('admin.recovery_codes_once');
        abort_unless(is_array($codes), 404);

        return view('admin.auth.recovery-codes', compact('codes'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $audit->record('admin.logout', $user->id, $user);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = (int) $request->session()->get('admin.pending_user_id');

        return $id ? User::query()->find($id) : null;
    }

    private function completeLogin(Request $request, User $user, AuditLogger $audit, bool $forgetSetup = true): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('admin.pending_user_id');
        if ($forgetSetup) {
            $request->session()->forget(['admin.totp_setup_secret', 'admin.totp_setup_user_id']);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->record('admin.login.succeeded', $user->id, $user);

        return redirect()->route($request->session()->has('admin.recovery_codes_once') ? 'admin.recovery-codes' : 'admin.dashboard');
    }
}
