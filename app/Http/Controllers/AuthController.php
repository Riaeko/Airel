<?php

namespace App\Http\Controllers;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $this->storeSafeIntendedNext($request);

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'The provided credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $this->ensureWorkspaceExists($user);

        return redirect()->intended(route('workspace'));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless((bool) config('app.demo_login_enabled'), 404);

        $demoUser = User::query()->where('email', 'demo@airel.test')->first();

        if (! $demoUser instanceof User) {
            $demoUser = User::query()->create([
                'name' => 'Airel Demo',
                'email' => 'demo@airel.test',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]);
        }

        $this->ensureWorkspaceExists($demoUser);

        Auth::login($demoUser, true);
        $request->session()->regenerate();

        return redirect()->intended(route('workspace'));
    }

    public function showRegister(Request $request): View
    {
        $this->storeSafeIntendedNext($request);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'locale' => in_array($request->session()->get('locale'), ['en', 'id'], true)
                ? $request->session()->get('locale')
                : 'en',
            'password' => Hash::make($validated['password']),
        ]);

        $this->ensureWorkspaceExists($user);

        Auth::login($user);
        $request->session()->regenerate();

        if ((bool) config('app.email_verification_required')) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('workspace'));
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = PasswordBroker::sendResetLink($credentials);

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Please wait before retrying.')]);
        }

        // Always return the same neutral message to prevent email enumeration.
        return back()->with('status', __('If an account matches that email, a password reset link has been sent.'));
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $status = PasswordBroker::reset(
            $validated,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();

                $user->revokeSessions();

                event(new PasswordReset($user));
            }
        );

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', __('Your password has been reset. You can sign in now.'));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('workspace'));
        }

        return view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()
            ->intended(route('workspace'))
            ->with('status', __('Your email address has been verified.'));
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('workspace'));
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', __('A new verification link has been sent to your email address.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function switchLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:en,id'],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);

        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $user->update(['locale' => $locale]);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return back();
    }

    private function storeSafeIntendedNext(Request $request): void
    {
        $next = (string) $request->query('next', '');

        // Only accept strict relative shared-note paths to prevent open redirects.
        if (preg_match('#^/s/[A-Za-z0-9_-]{8,64}$#', $next) === 1) {
            redirect()->setIntendedUrl($next);
        }
    }

    private function ensureWorkspaceExists(User $user): void
    {
        if ($user->workspaces()->exists()) {
            return;
        }

        $workspace = Workspace::query()->create([
            'user_id' => $user->id,
            'name' => 'Personal Knowledge OS',
        ]);

        Page::query()->create([
            'workspace_id' => $workspace->id,
            'title' => 'Getting Started',
            'icon' => '📄',
            'status' => PageStatus::Draft,
            'category' => 'General',
            'is_pinned' => true,
            'position' => 1,
            'graph_x' => 360,
            'graph_y' => 220,
            'content' => "# Getting Started\n\nWrite Markdown notes and link ideas with `[[Page Title]]` syntax.\n",
        ]);
    }
}
