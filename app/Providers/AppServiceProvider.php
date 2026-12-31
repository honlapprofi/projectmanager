<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Auth\Listeners\RecordAuthenticationEvents;
use App\Modules\Projects\Models\Project;
use App\Modules\Settings\Services\MailSettings;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsRepository::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureModels();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureMail();

        Event::subscribe(RecordAuthenticationEvents::class);
    }

    private function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands($this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        Password::defaults(function (): Password {
            $rule = Password::min(config()->integer('projectmanager.password.min_length'))->max(128);

            if (! $this->app->isProduction() && ! $this->app->runningUnitTests()) {
                return $rule;
            }

            $rule = $rule->letters()->mixedCase()->numbers()->symbols();

            return config()->boolean('projectmanager.password.check_uncompromised')
                ? $rule->uncompromised()
                : $rule;
        });
    }

    private function configureModels(): void
    {
        // Fejlesztés közben azonnal kiderül a lusta betöltés (N+1) és a
        // nem engedélyezett mező írása.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Rövid, refaktorálásbiztos típusnevek az adatbázisban.
        Relation::enforceMorphMap([
            'user' => User::class,
            'workspace' => Workspace::class,
            'project' => Project::class,
            'task' => Task::class,
            'task_status' => TaskStatus::class,
            'activity_log' => ActivityLog::class,
        ]);
    }

    private function configureAuthorization(): void
    {
        Gate::define('admin', static fn (User $user): bool => $user->isAdmin());
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('web', static fn (Request $request): Limit => Limit::perMinute(240)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('sensitive', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('comments', static fn (Request $request): Limit => Limit::perMinute(30)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('uploads', static fn (Request $request): Limit => Limit::perMinute(20)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }

    private function configureMail(): void
    {
        // A levelekbe kerulo nev es cim felhasznaloi szoveg: ne lehessen belole link vagy kep.
        Markdown::withSecuredEncoding();

        // Az adatbázisban tárolt SMTP-beállítás csak akkor töltődik be,
        // amikor ténylegesen levelet küldünk.
        $this->app->afterResolving('mail.manager', function (): void {
            $this->app->make(MailSettings::class)->apply();
        });
    }
}
