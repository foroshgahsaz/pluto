<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_login_with_mobile_reaches_authenticated_session(): void
    {
        $user = User::factory()->create([
            'mobile' => '09121112233',
            'email' => 'editor@example.com',
            'password' => 'SecretPass!123',
            'is_active' => true,
            'is_blocked' => false,
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'login' => '09121112233',
                'password' => 'SecretPass!123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('SecretPass!123', $user->fresh()->password));
    }

    public function test_password_login_with_email_works(): void
    {
        $user = User::factory()->create([
            'mobile' => '09121112234',
            'email' => 'chief@example.com',
            'password' => 'SecretPass!123',
            'is_active' => true,
            'is_blocked' => false,
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'chief@example.com',
                'password' => 'SecretPass!123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_user_cannot_login(): void
    {
        User::factory()->blocked()->create([
            'mobile' => '09121112235',
            'password' => 'SecretPass!123',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'login' => '09121112235',
                'password' => 'SecretPass!123',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }
}
