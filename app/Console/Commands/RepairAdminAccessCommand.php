<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\MobileNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class RepairAdminAccessCommand extends Command
{
    protected $signature = 'pluto:repair-admin
        {--password= : Plain password to set (defaults to SEED_SUPER_ADMIN_PASSWORD)}
        {--mobile= : Mobile to set (defaults to SEED_SUPER_ADMIN_MOBILE)}';

    protected $description = 'Diagnose session/auth config and reset the super admin password for Runflare';

    public function handle(): int
    {
        $this->info('--- Auth / session diagnosis ---');
        $this->line('APP_URL='.(string) config('app.url'));
        $this->line('APP_KEY='.(config('app.key') ? ('set ('.strlen((string) config('app.key')).' chars)') : 'EMPTY'));
        $this->line('session.driver='.(string) config('session.driver'));
        $this->line('session.secure='.var_export(config('session.secure'), true));
        $this->line('session.domain='.var_export(config('session.domain'), true));
        $this->line('session.same_site='.var_export(config('session.same_site'), true));
        $this->line('sessions_table='.(Schema::hasTable('sessions') ? 'yes' : 'no'));
        $this->line('livewire_assets_published='.(is_file(public_path('vendor/livewire/manifest.json')) ? 'yes' : 'NO — run: php artisan vendor:publish --tag=livewire:assets --force'));

        $sessionsPath = storage_path('framework/sessions');
        if (! is_dir($sessionsPath)) {
            @mkdir($sessionsPath, 0775, true);
        }
        $this->line('sessions_path='.$sessionsPath);
        $this->line('sessions_path_writable='.(is_dir($sessionsPath) && is_writable($sessionsPath) ? 'yes' : 'no'));

        $appKey = (string) config('app.key');
        if ($appKey === '') {
            $this->error('APP_KEY is empty. Set it in Runflare Env (without quotes), then: php artisan config:clear && php artisan config:cache');

            return self::FAILURE;
        }
        if (str_starts_with($appKey, '"') || str_starts_with($appKey, "'")) {
            $this->error('APP_KEY still has quotes. Remove surrounding quotes in Runflare Env and recache config.');

            return self::FAILURE;
        }

        $mobile = MobileNormalizer::normalize((string) ($this->option('mobile') ?: config('pluto.seed.super_admin_mobile')));
        $password = (string) ($this->option('password') ?: config('pluto.seed.super_admin_password'));
        $password = trim($password, " \t\n\r\0\x0B\"'");

        if ($mobile === null || $password === '') {
            $this->error('Mobile/password missing. Check SEED_SUPER_ADMIN_MOBILE / SEED_SUPER_ADMIN_PASSWORD.');

            return self::FAILURE;
        }

        $user = User::query()->where('is_super_admin', true)->orderBy('id')->first()
            ?? User::query()->where('mobile', $mobile)->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => (string) config('pluto.seed.super_admin_name'),
                'mobile' => $mobile,
                'email' => config('pluto.seed.super_admin_email'),
                'password' => $password,
                'is_super_admin' => true,
                'is_active' => true,
                'is_blocked' => false,
                'mobile_verified_at' => now(),
                'email_verified_at' => now(),
            ]);
            $this->warn("Created missing super admin #{$user->id}");
        } else {
            $user->forceFill([
                'mobile' => $mobile,
                'email' => config('pluto.seed.super_admin_email') ?: $user->email,
                'password' => $password,
                'is_super_admin' => true,
                'is_active' => true,
                'is_blocked' => false,
            ])->save();
            $this->info("Updated super admin #{$user->id}");
        }

        $user->refresh();
        $this->line('login_mobile='.$user->mobile);
        $this->line('login_email='.(string) $user->email);
        $this->line('password_check='.(Hash::check($password, $user->password) ? 'ok' : 'FAIL'));
        $this->line('can_access_panel='.($user->canAccessPanel(filament()->getPanel('admin')) ? 'yes' : 'no'));

        $this->newLine();
        $this->info('Use these credentials on /admin :');
        $this->line("  mobile: {$user->mobile}");
        $this->line('  password: (the SEED_SUPER_ADMIN_PASSWORD value without quotes)');
        $this->newLine();
        if (config('session.driver') === 'file') {
            $this->warn('SESSION_DRIVER=file can break login on multi-replica Runflare pods. Prefer SESSION_DRIVER=database.');
        }

        $this->comment('If login still bounces:');
        $this->comment('  1) php artisan vendor:publish --tag=livewire:assets --force   # Runflare nginx 404s dynamic Livewire .js');
        $this->comment('  2) Set SESSION_DRIVER=database (shared MySQL across pods)');
        $this->comment('  3) APP_URL without trailing slash');
        $this->comment('  4) php artisan config:clear && php artisan config:cache');
        $this->newLine();
        $this->comment('Useful checks:');
        $this->comment('  curl -sI "$APP_URL/vendor/livewire/livewire.min.js" | head -1   # must be HTTP 200');
        $this->comment('  tail -n 80 storage/logs/laravel-'.date('Y-m-d').'.log');

        return Hash::check($password, $user->password) ? self::SUCCESS : self::FAILURE;
    }
}
