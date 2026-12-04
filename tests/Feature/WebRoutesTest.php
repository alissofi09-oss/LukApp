<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_and_protection(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión')->assertSee('csrf-token', false);
        $this->get('/registro')->assertOk();
        $this->get('/olvide-contrasena')->assertNotFound();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard.html')->assertRedirect('/dashboard');
    }

    public function test_user_navigation_and_role_guards(): void
    {
        $user = User::factory()->create(['name' => 'Camila Torres']);
        $this->actingAs($user);

        foreach (['/dashboard', '/movimientos', '/estadisticas', '/metas', '/configuracion'] as $page) {
            $this->get($page)->assertOk()->assertSee('Camila Torres');
        }
        $this->get('/admin')->assertRedirect('/dashboard');
        $this->get('/login')->assertRedirect('/dashboard');
    }

    public function test_admin_can_open_both_panels(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/dashboard')->assertOk();
        $this->get('/admin')->assertOk()->assertSee('Modo administración')->assertSee('adminPasswordForm');
        $this->get('/login')->assertRedirect('/admin');
    }

    public function test_support_lands_on_finances_and_sees_support_panel_link(): void
    {
        $user = User::factory()->create();
        $user->setAdminRole(\App\Support\AdminRoles::SUPPORT);
        $this->actingAs($user->fresh());
        $this->get('/login')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Panel de soporte')->assertDontSee('Panel de administración');
        $this->get('/admin')->assertOk()->assertSee('Modo soporte')->assertDontSee('adminPasswordForm')->assertDontSee('Configuración Admin');
    }

    public function test_blocked_user_session_is_closed(): void
    {
        $this->actingAs(User::factory()->blocked()->create());
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_pages_are_not_cached_so_back_button_cannot_reopen_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/dashboard')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));

        // Tras cerrar sesión, volver a pedir la página lleva al login
        $this->app['auth']->guard('web')->logout();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_static_assets_keep_their_cache(): void
    {
        $this->get('/up')->assertOk();
        $this->assertStringNotContainsString('no-store', (string) $this->get('/api/categories')->headers->get('Cache-Control'));
    }
}
