<?php

namespace App\Providers;

use App\Enums\Records\AuditAction;
use App\Enums\StaffRole;
use App\Models\User;
use App\Support\PostgresConnection;
use Carbon\CarbonImmutable;
use Carbon\Translator;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('pgsql', fn (...$arguments) => new PostgresConnection(...$arguments));

        // The two ids that are a number and no UUID. PostgreSQL refuses anything else, and one that is too long, with an
        // error; now it is a page that isn't there. Here and not in boot(): Fortify adds its addresses before that.
        Route::patterns(['staff' => '[0-9]{1,18}', 'passkey' => '[0-9]{1,18}']);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->guardThePractice();
        $this->encryptRecords();
        $this->writeDatesAsOnAruba();
        $this->followTheLanguage();
    }

    /**
     * Who may open what. Every route of the practice names one of the first three gates, and a page asks for those
     * as auth.can (HandleInertiaRequests).
     */
    protected function guardThePractice(): void
    {
        // Someone who is switched off isn't found at all, so what they had open stops at the next request.
        Auth::provider('staff', fn ($app, array $config) => new EloquentUserProvider($app['hash'], $config['model'])
            ->withQuery(fn ($query) => $query->where('is_active', true)));

        // Everything that says who comes: the calendar, appointments and messages.
        Gate::define('patients', fn (User $user) => $user->role !== StaffRole::Owner);
        // What visitors see, and what the ads bring.
        Gate::define('site', fn (User $user) => $user->role !== StaffRole::Practitioner);
        Gate::define('staff', fn (User $user) => $user->role === StaffRole::Lead);

        // Changing when someone can be booked: your own hours, or as the boss also those of the others. Null is everyone.
        Gate::define('schedule', fn (User $user, ?User $practitioner) => $user->role === StaffRole::Lead || $user->is($practitioner));

        // A passkey opens the practice by itself, so a new one is in the log too. The package keeps it in a table of its own.
        Event::listen(fn (PasskeyRegistered|PasskeyDeleted $event) => Auth::user()?->audit(AuditAction::Changed, ['passkeys']));
    }

    /**
     * What a model encrypts is health data, and has a key of its own, so that APP_KEY can be replaced
     * without touching a record. The key is looked for when something is encrypted, not at the start:
     * without it the rest of the app works, and nothing is saved with the wrong key.
     */
    protected function encryptRecords(): void
    {
        Model::encryptUsing(proxy(Encrypter::class, function () {
            $key = config('practice.records_key') ?: throw new RuntimeException(
                'RECORDS_KEY is empty. Make a key with "php artisan key:generate --show" and put it in .env.',
            );

            return new Encrypter(base64_decode(Str::after($key, 'base64:')), config('app.cipher'));
        }));

        // Fortify follows the models, but the second factor of staff is no health data.
        Fortify::encryptUsing(proxy(Encrypter::class, fn () => app('encrypter')));
    }

    /**
     * Numbers and links are in the language of the page or the email, not only its texts.
     */
    protected function followTheLanguage(): void
    {
        Event::listen(function (LocaleUpdated $event) {
            Number::useLocale($event->locale);
            URL::defaults(['locale' => $event->locale]);
        });
    }

    /**
     * Carbon writes Papiamento as on Curaçao, and has Wednesday and Thursday the wrong way round.
     */
    protected function writeDatesAsOnAruba(): void
    {
        Translator::get()->setMessages('pap', [
            'formats' => ['LT' => 'HH:mm'],
            'weekdays' => ['diadomingo', 'dialuna', 'diamars', 'diaranson', 'diahuebs', 'diabierna', 'diasabra'],
            'months' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'october', 'november', 'december'],
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Number::useCurrency(config('practice.currency'));

        // Outside production a field that would be dropped without a word, or a query per row, is an error.
        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
