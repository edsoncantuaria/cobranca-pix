<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordPt;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_and_pages_render(): void
    {
        $this->get('/cobrancas')->assertRedirect('/entrar');
        foreach (['/', '/entrar', '/criar-conta', '/recuperar-acesso'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_login_screen_never_shows_credentials(): void
    {
        $this->seed();
        $html = $this->get('/entrar')->getContent();
        $this->assertStringNotContainsString('demo@quita.example', $html);
        $this->assertStringNotContainsString('quita-demo-2026', $html);
    }

    public function test_register_creates_account_with_webhook_credentials_and_logs_in(): void
    {
        $this->post('/criar-conta', [
            'merchant_name' => 'Marina Design', 'name' => 'Marina Costa', 'email' => 'Marina@Exemplo.com',
            'password' => 'senha1234', 'password_confirmation' => 'senha1234', 'ack' => '1',
        ])->assertRedirect('/cobrancas/nova');

        $user = User::where('email', 'marina@exemplo.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotEmpty($user->webhook_token);
        $this->assertNotEmpty($user->webhook_secret);
        $this->assertSame('Marina Design', $user->merchant_name);
    }

    public function test_register_requires_the_demo_acknowledgement(): void
    {
        $this->post('/criar-conta', [
            'merchant_name' => 'X', 'name' => 'X', 'email' => 'x@y.com', 'password' => 'senha1234', 'password_confirmation' => 'senha1234',
        ])->assertSessionHasErrors('ack');
        $this->assertSame(0, User::count());
    }

    public function test_register_rejects_weak_password_and_duplicate_email(): void
    {
        User::factory()->create(['email' => 'a@b.com']);
        $this->post('/criar-conta', ['merchant_name' => 'X', 'name' => 'X', 'email' => 'a@b.com', 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_logout_and_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'senha1234']);
        $this->post('/entrar', ['email' => $user->email, 'password' => 'errada'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/entrar', ['email' => $user->email, 'password' => 'senha1234'])->assertRedirect('/cobrancas');
        $this->assertAuthenticatedAs($user);
        $this->post('/sair')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_password_reset_sends_pt_mail_and_token_is_single_use(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'senha1234']);

        $this->post('/recuperar-acesso', ['email' => $user->email])->assertSessionHas('toast');
        $this->post('/recuperar-acesso', ['email' => 'ninguem@exemplo.com'])->assertSessionHas('toast');
        Notification::assertSentTo($user, ResetPasswordPt::class, function (ResetPassword $n) use ($user, &$token) {
            $token = $n->token;
            $mail = $n->toMail($user);
            $this->assertSame('Redefinir sua senha · Quita', $mail->subject);

            return true;
        });
        Notification::assertCount(1);

        $this->get('/redefinir-senha/'.$token.'?email='.urlencode($user->email))->assertOk();
        $payload = ['token' => $token, 'email' => $user->email, 'password' => 'novasenha99', 'password_confirmation' => 'novasenha99'];
        $this->post('/redefinir-senha', $payload)->assertRedirect('/entrar');
        $this->assertTrue(Hash::check('novasenha99', $user->fresh()->password));

        $this->post('/redefinir-senha', $payload)->assertSessionHasErrors('email');
    }
}
