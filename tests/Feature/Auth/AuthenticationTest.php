<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Acesse sua conta');
        $response->assertSee('Página inicial');
        $response->assertSee('auth-card');
        $response->assertSee('iconify-icon/3.0.3/iconify-icon.min.js');
        $response->assertSee('solar:user-rounded-linear', false);
        $response->assertSee('solar:lock-keyhole-linear', false);
        $response->assertSee('solar:eye-linear', false);
        $response->assertDontSee('Elias Gomes');
        $response->assertDontSee('wa.me');
    }

    public function test_home_page_introduces_the_platform_and_links_to_login(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Aprenda, construa');
        $response->assertSee('Elias Gomes');
        $response->assertSee('35+');
        $response->assertSee('Falar no WhatsApp');
        $response->assertSee('iconify-icon/3.0.3/iconify-icon.min.js');
        $response->assertSee('solar:square-academic-cap-linear', false);
        $response->assertSee('logos:whatsapp-icon', false);
        $response->assertSee('solar:alt-arrow-down-linear', false);
        $response->assertSee(route('login'));
        $response->assertDontSee('name="password"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $role = $user->role ?? $user->refresh()->role;

        $expectedTarget = match ($role) {
            'admin' => route('admin.dashboard'),
            'professor' => route('professor.dashboard'),
            'aluno' => route('aluno.dashboard'),
            default => route('dashboard', absolute: false),
        };

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect($expectedTarget);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
