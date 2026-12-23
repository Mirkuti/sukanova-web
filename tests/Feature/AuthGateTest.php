<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Every page behind the login must actually be behind it. Firebase is
 * faked here: these test the gate and the routing, not Google's servers.
 */
class AuthGateTest extends TestCase
{
    /** @return string[] */
    public static function guardedRoutes(): array
    {
        return [
            ['/dashboard'],
            ['/analytics'],
            ['/notifications'],
            ['/settings'],
            ['/live'],
        ];
    }

    /** @dataProvider guardedRoutes */
    public function test_a_signed_out_visitor_is_sent_to_the_login(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
    }

    public function test_the_login_page_renders_without_a_session(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to monitor your vinegar')
            ->assertSee('Forgot password?');
    }

    public function test_the_root_sends_you_to_the_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_a_bad_password_comes_back_as_a_readable_error(): void
    {
        // The real failure mode this covers: Firebase answers with
        // INVALID_LOGIN_CREDENTIALS, which is useless to a grower.
        Http::fake([
            'identitytoolkit.googleapis.com/*' => Http::response([
                'error' => ['message' => 'INVALID_LOGIN_CREDENTIALS'],
            ], 400),
        ]);

        $this->post('/login', ['email' => 'someone@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);

        $this->assertGuestSession();
    }

    public function test_an_empty_form_reports_both_fields(): void
    {
        $this->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Enter your email',
                'password' => 'Enter your password',
            ]);
    }

    public function test_a_successful_sign_in_stores_the_token_and_lands_on_the_dashboard(): void
    {
        Http::fake([
            'identitytoolkit.googleapis.com/*' => Http::response([
                'localId' => 'uid-1',
                'email' => 'grower@example.com',
                'idToken' => 'token-abc',
                'refreshToken' => 'refresh-abc',
                'expiresIn' => '3600',
            ]),
        ]);

        $this->post('/login', ['email' => 'grower@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('token-abc', session('firebase.id_token'));
        $this->assertSame('grower@example.com', session('firebase.email'));
    }

    public function test_signing_out_clears_the_session(): void
    {
        $this->withFirebaseSession();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuestSession();
    }

    private function withFirebaseSession(): void
    {
        $this->withSession(['firebase' => [
            'uid' => 'uid-1',
            'email' => 'grower@example.com',
            'id_token' => 'token-abc',
            'refresh_token' => 'refresh-abc',
            'expires_at' => time() + 3600,
        ]]);
    }

    private function assertGuestSession(): void
    {
        $this->assertNull(session('firebase.id_token'));
    }
}
