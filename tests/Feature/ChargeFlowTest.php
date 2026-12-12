<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\User;
use App\Services\ChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChargeFlowTest extends TestCase
{
    use RefreshDatabase;

    private function make(User $u, int $cents = 2500, string $due = 'today'): Charge
    {
        return app(ChargeService::class)->create($u, ['amount_cents' => $cents, 'description' => 'Serviço', 'payer_name' => 'Marina', 'due_on' => now()->modify($due)->toDateString()]);
    }

    public function test_create_charge_via_form_parses_brazilian_money(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/cobrancas', [
            'amount' => 'R$ 1.250,50', 'description' => 'Consultoria', 'payer_name' => 'Marina', 'due_on' => now()->toDateString(),
        ])->assertRedirect();

        $c = $user->charges()->firstOrFail();
        $this->assertSame(125050, $c->amount_cents);
        $this->assertStringContainsString('1250.50', $c->payload);
    }

    public function test_validation_rejects_bad_amount_and_past_due_date(): void
    {
        $user = User::factory()->create();
        $base = ['description' => 'x', 'payer_name' => 'y', 'due_on' => now()->toDateString()];
        $this->actingAs($user)->post('/cobrancas', $base + ['amount' => '0,50'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post('/cobrancas', $base + ['amount' => 'abc'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post('/cobrancas', ['amount' => '10', 'due_on' => now()->subDay()->toDateString()] + $base)->assertSessionHasErrors('due_on');
        $this->assertSame(0, Charge::count());
    }

    public function test_user_cannot_see_or_change_someone_elses_charge(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $c = $this->make($owner);

        $this->actingAs($other)->get("/cobrancas/{$c->id}")->assertNotFound();
        $this->actingAs($other)->delete("/cobrancas/{$c->id}")->assertNotFound();
        $this->actingAs($other)->post("/cobrancas/{$c->id}/simular")->assertNotFound();
        $this->actingAs($other)->get('/cobrancas')->assertDontSee($c->payer_name.' ·');
        $this->assertNotNull($c->fresh());
    }

    public function test_list_filters_and_totals(): void
    {
        $user = User::factory()->create();
        $open = $this->make($user, 10000, '+3 days');
        $overdue = $this->make($user, 5000, '-2 days');
        $paid = $this->make($user, 2500);
        $paid->markPaid(2500, 'demo');

        $this->actingAs($user)->get('/cobrancas')->assertOk()->assertSee('R$ 100,00')->assertSee('R$ 50,00');
        $this->actingAs($user)->get('/cobrancas?filtro=pagas')->assertSee($paid->code())->assertDontSee($open->code().'</td>', false);
        $this->actingAs($user)->get('/cobrancas?filtro=vencidas')->assertSee($overdue->code());
        $this->actingAs($user)->get('/cobrancas?q=inexistente')->assertSee('Nenhuma cobrança nesse filtro');
    }

    public function test_delete_open_charge_and_block_paid(): void
    {
        $user = User::factory()->create();
        $open = $this->make($user);
        $paid = $this->make($user);
        $paid->markPaid(2500, 'demo');

        $this->actingAs($user)->delete("/cobrancas/{$open->id}")->assertRedirect('/cobrancas');
        $this->assertSoftDeleted($open);
        $this->actingAs($user)->delete("/cobrancas/{$paid->id}")->assertSessionHasErrors('charge');
        $this->assertNotSoftDeleted($paid);
        $this->assertSame('NV-0003', $this->make($user)->code(), 'código de cobrança apagada não é reaproveitado');
    }

    public function test_demo_simulation_pays_exact_or_creates_pending_difference(): void
    {
        $user = User::factory()->create();
        $a = $this->make($user, 4000);
        $b = $this->make($user, 4000);

        $this->actingAs($user)->post("/cobrancas/{$a->id}/simular")->assertRedirect();
        $this->assertSame(Charge::PAID, $a->fresh()->status);

        $this->actingAs($user)->post("/cobrancas/{$b->id}/simular", ['diferente' => 1])->assertRedirect();
        $this->assertSame(Charge::OPEN, $b->fresh()->status);
        $this->actingAs($user)->get('/conferencia')->assertSee('Valor diferente do esperado')->assertSee('Aceitar diferença');
    }

    public function test_simulation_is_off_when_demo_is_disabled(): void
    {
        config(['nulva.demo' => false]);
        $user = User::factory()->create();
        $c = $this->make($user);
        $this->actingAs($user)->post("/cobrancas/{$c->id}/simular")->assertNotFound();
    }

    public function test_settings_update_and_webhook_rotation(): void
    {
        $user = User::factory()->create();
        $oldToken = $user->webhook_token;
        $this->actingAs($user)->put('/configuracoes', ['merchant_name' => 'Ateliê Lume', 'merchant_city' => 'Niterói'])->assertSessionHas('toast');
        $this->assertSame('Ateliê Lume', $user->fresh()->merchant_name);
        $this->actingAs($user)->post('/configuracoes/webhook');
        $this->assertNotSame($oldToken, $user->fresh()->webhook_token);
        $this->actingAs($user)->get('/configuracoes')->assertOk()->assertSee('data-confirm=', false);
    }
}
