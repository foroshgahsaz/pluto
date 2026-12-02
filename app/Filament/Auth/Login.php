<?php

namespace App\Filament\Auth;

use App\Models\User;
use App\Services\Auth\LoginAuditor;
use App\Services\Auth\OtpService;
use App\Support\MobileNormalizer;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Auth\Events\Failed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use SensitiveParameter;
use Throwable;

class Login extends BaseLogin
{
    #[Url]
    public string $mode = 'password';

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return 'ورود به پنل پلوتون';
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        return $this->mode === 'otp'
            ? 'ورود با کد یکبارمصرف'
            : 'ورود با نام کاربری و رمز عبور';
    }

    #[Exposed]
    public function switchToOtp(): void
    {
        $this->mode = 'otp';
        $this->cacheSchema('form', null);
        $this->form->fill();
    }

    #[Exposed]
    public function switchToPassword(): void
    {
        $this->mode = 'password';
        $this->cacheSchema('form', null);
        $this->form->fill();
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        if ($this->mode === 'otp') {
            return [
                $this->getRequestOtpFormAction(),
                $this->getVerifyOtpFormAction(),
                $this->getSwitchToPasswordAction(),
            ];
        }

        return [
            $this->getAuthenticateFormAction(),
            $this->getSwitchToOtpAction(),
        ];
    }

    protected function getSwitchToOtpAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('switchToOtp')
            ->label('ورود با OTP')
            ->link()
            ->action('switchToOtp');
    }

    protected function getSwitchToPasswordAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('switchToPassword')
            ->label('ورود با رمز عبور')
            ->link()
            ->action('switchToPassword');
    }

    protected function getRequestOtpFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('requestOtp')
            ->label('ارسال کد')
            ->color('gray')
            ->action('requestOtp');
    }

    protected function getVerifyOtpFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('verifyOtp')
            ->label('تأیید و ورود')
            ->submit('verifyOtp');
    }

    #[Exposed]
    public function requestOtp(OtpService $otpService): void
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return;
        }

        $data = $this->form->getState();
        $otpService->request((string) ($data['mobile'] ?? ''));

        Notification::make()
            ->title('کد ارسال شد')
            ->body('اگر شماره معتبر باشد، کد یکبارمصرف ارسال می‌شود.')
            ->success()
            ->send();
    }

    #[Exposed]
    public function verifyOtp(OtpService $otpService): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $user = $otpService->verify((string) ($data['mobile'] ?? ''), (string) ($data['code'] ?? ''));

        if (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            $this->auditFailure(user: $user, method: 'otp', mobile: $user->mobile, meta: ['reason' => 'panel_denied']);
            throw ValidationException::withMessages([
                'data.code' => 'دسترسی به پنل برای این حساب مجاز نیست.',
            ]);
        }

        return $this->completeLogin($user, remember: false, method: 'otp');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        if ($this->mode === 'otp') {
            return $schema
                ->components([
                    TextInput::make('mobile')
                        ->label('شماره موبایل')
                        ->tel()
                        ->required()
                        ->autofocus(),
                    TextInput::make('code')
                        ->label('کد یکبارمصرف')
                        ->numeric()
                        ->length(6)
                        ->required()
                        ->autocomplete('one-time-code'),
                ]);
        }

        return parent::form($schema);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('موبایل یا ایمیل')
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim((string) ($data['login'] ?? ''));

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return [
                'email' => $login,
                'password' => $data['password'],
            ];
        }

        return [
            'mobile' => MobileNormalizer::normalize($login),
            'password' => $data['password'],
        ];
    }

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $credentials = $this->getCredentialsFromFormData($data);

        $user = $this->findUserForCredentials($credentials);

        if (! $user || ! Hash::check((string) $credentials['password'], $user->password)) {
            $this->auditFailure(
                method: 'password',
                mobile: $credentials['mobile'] ?? null,
                email: $credentials['email'] ?? null,
            );
            event(new Failed(Filament::getAuthGuard(), $user, $credentials));
            $this->throwFailureValidationException();
        }

        if (! $this->isUserAllowedToAccessPanel($user)) {
            $this->auditFailure(
                user: $user,
                method: 'password',
                mobile: $user->mobile,
                email: $user->email,
                meta: ['reason' => 'panel_denied'],
            );
            $this->throwFailureValidationException();
        }

        return $this->completeLogin(
            $user,
            remember: (bool) ($data['remember'] ?? false),
            method: 'password',
        );
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => 'اطلاعات ورود نادرست است.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function findUserForCredentials(array $credentials): ?User
    {
        if (! empty($credentials['email'])) {
            return User::query()->where('email', $credentials['email'])->first();
        }

        if (! empty($credentials['mobile'])) {
            return User::query()->where('mobile', $credentials['mobile'])->first();
        }

        return null;
    }

    protected function completeLogin(User $user, bool $remember, string $method): LoginResponse
    {
        // Regenerate FIRST, then login into the new session id. Login-before-regenerate
        // (especially with destroy=true) is flaky behind Livewire + multi-pod proxies.
        $session = request()->session();
        $session->regenerate();
        Filament::auth()->login($user, $remember);
        $session->put('pluto_auth_guard', Filament::getAuthGuard());
        $session->save();

        try {
            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ])->save();

            app(LoginAuditor::class)->record('login_success', user: $user, method: $method);
        } catch (Throwable) {
            // Never block successful auth because auditing failed.
        }

        return app(LoginResponse::class);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    protected function auditFailure(
        ?User $user = null,
        ?string $method = null,
        ?string $mobile = null,
        ?string $email = null,
        ?array $meta = null,
    ): void {
        try {
            app(LoginAuditor::class)->record(
                'login_failed',
                user: $user,
                method: $method,
                mobile: $mobile,
                email: $email,
                meta: $meta,
            );
        } catch (Throwable) {
            // ignore
        }
    }
}
