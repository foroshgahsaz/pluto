<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\LoginAuditor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class BootstrapAdminCommand extends Command
{
    protected $signature = 'pluto:bootstrap-admin
        {--mobile=09121111111 : Fixed admin mobile (does not read SEED_* env)}
        {--email=root@pluto.local : Fixed admin email}
        {--password=PlutoAdmin23456 : Fixed admin password (no shell metacharacters)}';

    protected $description = 'Create/reset a fixed super admin (hardcoded defaults, independent of SEED_* env)';

    public function handle(): int
    {
        $mobile = (string) $this->option('mobile');
        $email = (string) $this->option('email');
        $password = (string) $this->option('password');

        $user = User::query()->updateOrCreate(
            ['mobile' => $mobile],
            [
                'name' => 'Bootstrap Admin',
                'email' => $email,
                'password' => $password,
                'is_super_admin' => true,
                'is_active' => true,
                'is_blocked' => false,
                'mobile_verified_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        $user->refresh();

        $this->info("admin_id={$user->id}");
        $this->line("mobile={$user->mobile}");
        $this->line("email={$user->email}");
        $this->line('password_check='.(Hash::check($password, $user->password) ? 'ok' : 'FAIL'));
        $this->line('can_access_panel='.($user->canAccessPanel(filament()->getPanel('admin')) ? 'yes' : 'no'));

        $attemptMobile = Auth::attempt(['mobile' => $mobile, 'password' => $password]);
        Auth::logout();
        $attemptEmail = Auth::attempt(['email' => $email, 'password' => $password]);
        Auth::logout();

        $this->line('auth_attempt_mobile='.($attemptMobile ? 'ok' : 'FAIL'));
        $this->line('auth_attempt_email='.($attemptEmail ? 'ok' : 'FAIL'));

        app(LoginAuditor::class)->record(
            'login_success',
            user: $user,
            method: 'bootstrap',
            mobile: $mobile,
            email: $email,
            meta: ['source' => 'pluto:bootstrap-admin'],
        );

        $loginPath = app_path('Filament/Auth/Login.php');
        $this->line('login_class_exists='.(is_file($loginPath) ? 'yes' : 'no'));
        $this->line('login_has_Exposed='.(is_file($loginPath) && str_contains((string) file_get_contents($loginPath), '#[Exposed]') ? 'yes' : 'no'));
        $this->line('session_driver='.(string) config('session.driver'));
        $this->line('sessions_table='.(Schema::hasTable('sessions') ? 'yes' : 'no'));

        $this->newLine();
        $this->info('Login at /admin with:');
        $this->line("  mobile: {$mobile}");
        $this->line("  password: {$password}");

        return ($attemptMobile && $attemptEmail) ? self::SUCCESS : self::FAILURE;
    }
}
