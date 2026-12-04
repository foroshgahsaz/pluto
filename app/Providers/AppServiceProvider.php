<?php

namespace App\Providers;

use App\Contracts\MalwareScanner;
use App\Contracts\SmsGateway;
use App\Listeners\RecordFailedBackup;
use App\Listeners\RecordSuccessfulBackup;
use App\Listeners\RecordUserLogout;
use App\Models\User;
use App\Services\Media\ClamAvMalwareScanner;
use App\Services\Media\NullMalwareScanner;
use App\Services\Sms\GhasedakSmsGateway;
use App\Services\Sms\KavenegarSmsGateway;
use App\Services\Sms\LogSmsGateway;
use App\Support\Tenancy\SiteContext;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SiteContext::class);

        $this->app->bind(SmsGateway::class, function () {
            return match (config('pluto.otp.driver', 'log')) {
                'kavenegar' => new KavenegarSmsGateway,
                'ghasedak' => new GhasedakSmsGateway,
                default => new LogSmsGateway,
            };
        });

        $this->app->bind(MalwareScanner::class, function () {
            return match (config('pluto.media.malware_scanner', 'null')) {
                'clamav' => new ClamAvMalwareScanner,
                default => new NullMalwareScanner,
            };
        });
    }

    public function boot(): void
    {
        // Runflare/MySQL: utf8mb4 indexes max key length is 1000 bytes (255*4=1020).
        // 120 keeps single and two-column string indexes safely under the limit.
        Schema::defaultStringLength(120);

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '') {
            URL::forceRootUrl($appUrl);
            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Runflare nginx serves missing *.js as HTTP 404 even when Laravel
        // streams Livewire's dynamic script route. Prefer a non-.js route, and
        // keep published public/vendor/livewire assets as the primary path.
        Livewire::setScriptRoute(function ($handle) {
            return Route::get(EndpointResolver::prefix().'/script', $handle);
        });

        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }

            if ($user->isPlatformAdmin()) {
                if (in_array($ability, User::developerOnlyPermissions(), true)) {
                    return false;
                }

                // Allow Spatie-style permission strings (e.g. articles.publish); leave model policies alone.
                if (str_contains($ability, '.')) {
                    return true;
                }
            }

            return null;
        });

        Event::listen(BackupWasSuccessful::class, RecordSuccessfulBackup::class);
        Event::listen(BackupHasFailed::class, RecordFailedBackup::class);
        Event::listen(Logout::class, RecordUserLogout::class);

        if (config('pluto.security.force_https')) {
            URL::forceScheme('https');
        }

        Blade::directive('jalali', function (string $expression): string {
            return "<?php echo e(\\App\\Support\\PersianDate::format({$expression})); ?>";
        });
    }
}
