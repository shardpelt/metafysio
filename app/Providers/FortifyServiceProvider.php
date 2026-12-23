<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Support\InternetLine;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedAnswer;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FailedReset;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulAnswer;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // The same answer whatever happened, because this page is open to everyone: it doesn't tell who has a login.
        foreach ([SuccessfulAnswer::class, FailedAnswer::class] as $answer) {
            $this->app->bind($answer, fn () => new SuccessfulPasswordResetLinkRequestResponse('If this address has a login, there is an email on its way with a link to choose a new password.'));
        }

        // Nor does the page that the link opens: an address without a login has a wrong link too.
        $this->app->bind(FailedReset::class, fn () => new FailedPasswordResetResponse(PasswordBroker::INVALID_TOKEN));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            // Whoever comes here has logged out, or was away too long: the back button shows nothing of before.
            Inertia::clearHistory();

            return Inertia::render('auth/Login', [
                'canResetPassword' => Features::enabled(Features::resetPasswords()),
                'status' => $request->session()->get('status'),
            ]);
        });

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            $login = $request->session()->get('login.id');

            // Per hour too: who has the password and tries five a minute, day and night, would be in within a month or two.
            return [Limit::perMinute(5)->by("minute|{$login}"), Limit::perHour(20)->by("hour|{$login}")];
        });

        RateLimiter::for('login', function (Request $request) {
            $line = InternetLine::of($request);
            $throttleKey = Str::transliterate(Str::lower($this->text($request, Fortify::username())).'|'.$line);

            // Per line too: each try keeps the server busy for half a second, and with another address each time the first
            // limit never comes. Not lower, because everyone at the practice shares a line.
            return [Limit::perMinute(5)->by($throttleKey), Limit::perMinute(20)->by($line)];
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($this->text($request, 'credential.id') ?: $request->session()->getId()).'|'.InternetLine::of($request),
            );
        });
    }

    /** Before anything is checked, a field can also be a list. */
    private function text(Request $request, string $field): string
    {
        $value = $request->input($field);

        return is_string($value) ? $value : '';
    }
}
