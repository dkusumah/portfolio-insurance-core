<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiRootRedirectTest extends TestCase
{
    public function test_api_root_redirects_to_client_login(): void
    {
        config(['app.frontend_url' => 'https://arx.kusumah.my.id']);

        $this->get('/')
            ->assertStatus(302)
            ->assertRedirect('https://arx.kusumah.my.id/login');
    }

    public function test_api_root_uses_the_configured_frontend_url_and_trims_trailing_slash(): void
    {
        config(['app.frontend_url' => 'http://localhost:8090/']);

        $this->get('/')
            ->assertStatus(302)
            ->assertRedirect('http://localhost:8090/login');
    }

    public function test_api_root_never_serves_the_framework_welcome_page(): void
    {
        $response = $this->get('/');

        $this->assertFalse($response->isSuccessful());
        $this->assertStringNotContainsString('Laravel', (string) $response->getContent());
    }

    public function test_api_root_redirect_is_not_wrapped_in_session_middleware(): void
    {
        $route = Route::getRoutes()->match(Request::create('/', 'GET'));

        $this->assertNotContains(StartSession::class, $route->gatherMiddleware());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }

    public function test_unknown_api_paths_still_return_a_not_found_response(): void
    {
        $this->getJson('/api/v1/does-not-exist')->assertNotFound();
    }
}
