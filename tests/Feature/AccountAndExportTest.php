<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\User;
use App\Services\ChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAndExportTest extends TestCase
{
    use RefreshDatabase;

    private function paid(User $u, string $payer = 'Marina', int $cents = 2500, string $desc = 'Serviço'): Charge
    {
        $c = app(ChargeService::class)->create($u, ['amount_cents' => $cents, 'description' => $desc, 'payer_name' => $payer, 'due_on' => now()->toDateString()]);
        $c->markPaid($cents, 'webhook');

        return $c;
    }

    public function test_account_update_rejects_taken_email_and_keeps_own(): void
    {
        $a = User::factory()->create(['email' => 'a@x.com']);
        User::factory()->create(['email' => 'b@x.com']);
        $this->actingAs($a)->put('/configuracoes/conta', ['name' => 'Novo Nome', 'email' => 'b@x.com'])->assertSessionHasErrors('email');
        $this->actingAs($a)->put('/configuracoes/conta', ['name' => 'Novo Nome', 'email' => 'A@x.com'])->assertSessionHas('toast');
        $this->assertSame('Novo Nome', $a->fresh()->name);
    }

    public function test_password_change_needs_current_password_and_a_different_strong_one(): void
    {
        $u = User::factory()->create(['password' => 'senha1234']);
        $this->actingAs($u)->put('/configuracoes/senha', ['current_password' => 'errada', 'password' => 'novasenha9', 'password_confirmation' => 'novasenha9'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/configuracoes/senha', ['current_password' => 'senha1234', 'password' => 'senha1234', 'password_confirmation' => 'senha1234'])->assertSessionHasErrors('password');
        $this->actingAs($u)->put('/configuracoes/senha', ['current_password' => 'senha1234', 'password' => 'novasenha9', 'password_confirmation' => 'novasenha9'])->assertSessionHas('toast');
        $this->assertTrue(Hash::check('novasenha9', $u->fresh()->password));
    }

    public function test_delete_account_requires_password_and_removes_everything(): void
    {
        $u = User::factory()->create(['password' => 'senha1234']);
        $c = $this->paid($u);

        $this->actingAs($u)->delete('/configuracoes/conta', ['current_password' => 'errada'])->assertSessionHasErrors('current_password');
        $this->assertNotNull($u->fresh());

        $this->actingAs($u)->delete('/configuracoes/conta', ['current_password' => 'senha1234'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull(User::find($u->id));
        $this->assertSame(0, Charge::withTrashed()->count());
        $this->get('/p/'.$c->public_token)->assertNotFound();
    }

    public function test_received_page_periods_totals_and_empty_state(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/recebidos')->assertOk()->assertSee('Nada recebido neste período');

        $this->paid($u, 'Ateliê Lume', 38000);
        $old = $this->paid($u, 'Padaria Antiga', 10000);
        $old->forceFill(['paid_at' => now()->subMonthsNoOverflow(3)])->save();

        $this->actingAs($u)->get('/recebidos')->assertSee('R$ 380,00')->assertSee('Ateliê Lume')->assertDontSee('Padaria Antiga')->assertSee('Ticket médio');
        $this->actingAs($u)->get('/recebidos?periodo=tudo')->assertSee('Padaria Antiga')->assertSee('R$ 480,00')->assertSee('R$ 240,00');
    }

    public function test_csv_export_is_scoped_to_the_user_and_neutralises_formulas(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $this->paid($u, '=HYPERLINK("http://x")', 12345, '+cmd');
        $this->paid($other, 'Outro Usuário');

        $res = $this->actingAs($u)->get('/recebidos.csv?periodo=tudo');
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Código;Pagador', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringContainsString('123,45', $csv);
        $this->assertStringNotContainsString('Outro Usuário', $csv);
    }

    public function test_pdf_receipt_only_for_paid_charges(): void
    {
        $u = User::factory()->create();
        $paid = $this->paid($u);
        $open = app(ChargeService::class)->create($u, ['amount_cents' => 100, 'description' => 'x', 'payer_name' => 'y', 'due_on' => now()->toDateString()]);

        $res = $this->get('/p/'.$paid->public_token.'/recibo.pdf');
        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->get('/p/'.$open->public_token.'/recibo.pdf')->assertNotFound();
    }

    public function test_duplicate_creates_a_new_open_charge_with_the_same_data(): void
    {
        $u = User::factory()->create();
        $src = $this->paid($u, 'Marina', 4200, 'Mensalidade');
        $this->actingAs($u)->post("/cobrancas/{$src->id}/duplicar")->assertRedirect();
        $copy = Charge::where('seq', 2)->firstOrFail();
        $this->assertSame(Charge::OPEN, $copy->status);
        $this->assertSame(4200, $copy->amount_cents);
        $this->assertSame('Mensalidade', $copy->description);
        $this->assertNotSame($src->txid, $copy->txid);
        $this->assertTrue($copy->due_on->isSameDay(now()->addDays(7)));

        $other = User::factory()->create();
        $this->actingAs($other)->post("/cobrancas/{$src->id}/duplicar")->assertNotFound();
    }

    public function test_branded_error_pages_and_security_headers(): void
    {
        $res = $this->get('/pagina-que-nao-existe');
        $res->assertNotFound()->assertSee('Ficha não encontrada')->assertSee('404');
        $res->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy');
    }

    public function test_hsts_only_on_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }
}
