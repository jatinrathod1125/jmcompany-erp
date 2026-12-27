<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        // tenant + owner user are created together, or not at all
        $user = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'plan_id' => Plan::where('slug', 'free')->value('id'),
                'name' => $data['business_name'],
                'slug' => strtolower($data['slug']),
                'business_type' => $data['business_type'],
                'email' => $data['email'],
                'trial_ends_at' => now()->addDays(14),
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // hashed by model cast
                'role' => 'owner',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->tenant->logActivity('signup', 'Business account created');

        // Optional email verification: sent only when a real mailer is
        // configured, and it never blocks login or setup.
        $this->sendVerificationEmail($user);

        return redirect()->route('tenant.setup', $user->tenant)
            ->with('success', 'Welcome to JM Company! Let us set up your business.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // brute-force guard: 5 failed attempts per minute per email+IP
        $key = 'login:' . Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Please try again in '
                    . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or password is wrong.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect($request->user()->homeUrl());
    }

    // one-click demo for interview / visitors: logs into the
    // Tea Post Cafe demo tenant (cafe@jmcompany.in).
    // Kept as POST + @csrf on purpose: a GET login route would be
    // login-CSRF-able and prefetchers/bots could trigger it. The
    // 419s came from an unstable APP_KEY (see Dockerfile.vercel),
    // not from the form, which already sends @csrf.
    // Gated on SEED_DEMO=true so a production install without the
    // demo seed can never one-click into a leftover demo account.
    public function demoLogin(Request $request)
    {
        abort_unless(filter_var(env('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN), 404);

        $user = User::where('email', 'cafe@jmcompany.in')->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->homeUrl());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    // ---- password reset (hashed token, 60 minute expiry) ----

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $email = Str::lower($data['email']);

        $key = 'password-reset:' . $email . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many reset requests. Please try again in '
                    . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }
        RateLimiter::hit($key, 60);

        $resetUrl = null;
        if ($user = User::where('email', $email)->first()) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            $this->mailLink($user->email, 'Reset your JM Company password',
                "Someone asked to reset the password for this account.\n\n"
                . "Open this link within 60 minutes to set a new password:\n{$resetUrl}\n\n"
                . 'If this was not you, ignore this email.');
        }

        // Same answer whether the email exists or not (no account
        // enumeration). The link itself is only flashed back in the
        // local environment, where there is usually no mailer.
        $response = back()->with('success',
            'If an account exists for that email, a password reset link has been sent.');
        if ($resetUrl && app()->environment('local')) {
            $response->with('reset_url', $resetUrl);
        }

        return $response;
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        $row = DB::table('password_reset_tokens')
            ->where('email', Str::lower($data['email']))->first();
        $valid = $row
            && Hash::check($data['token'], $row->token)
            && $row->created_at
            && \Illuminate\Support\Carbon::parse($row->created_at)->addMinutes(60)->isFuture();

        if (! $valid) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.']);
        }

        $user = User::where('email', Str::lower($data['email']))->first();
        if (! $user) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.']);
        }

        $user->forceFill([
            'password' => $data['password'], // hashed by model cast
            'remember_token' => Str::random(60),
        ])->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        RateLimiter::clear('login:' . Str::lower($user->email) . '|' . $request->ip());

        return redirect()->route('login')
            ->with('success', 'Password updated. Please login with your new password.');
    }

    // ---- optional email verification (signed link, never blocks) ----

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $request->user() && $request->user()->id === $user->id
            ? redirect($user->homeUrl())->with('success', 'Email verified. Thank you!')
            : redirect()->route('login')->with('success', 'Email verified. Please login.');
    }

    private function sendVerificationEmail(User $user): void
    {
        if ($user->email_verified_at || ! $this->mailConfigured()) {
            return;
        }

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->mailLink($user->email, 'Verify your JM Company email',
            "Welcome to JM Company!\n\nConfirm this email address within 60 minutes:\n{$url}\n\n"
            . 'You can keep using your workspace either way.');
    }

    /** A real mailer means MAIL_MAILER is set to something deliverable. */
    private function mailConfigured(): bool
    {
        $mailer = config('mail.default');

        return $mailer && ! in_array($mailer, ['log', 'array'], true);
    }

    private function mailLink(string $email, string $subject, string $body): void
    {
        if (! $this->mailConfigured()) {
            // No mailer: the link goes to the server log only, never
            // into the HTTP response (except local forgot, above).
            Log::info("[auth-mail] {$subject} for {$email}:\n{$body}");

            return;
        }

        try {
            Mail::raw($body, fn ($message) => $message->to($email)->subject($subject));
        } catch (\Throwable $e) {
            Log::warning("[auth-mail] sending to {$email} failed: {$e->getMessage()}\n{$body}");
        }
    }
}
