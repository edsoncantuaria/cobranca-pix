<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Installment;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\ChargeService;
use App\Services\Reconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InstallmentAndPartialPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_create_installment_charge_splits_cents_with_remainder_on_last_and_monthly_due_dates(): void
    {
        $due = Carbon::today()->addDays(2);
        $this->actingAs($this->user)->post('/cobrancas', [
            'amount' => '100,00',
            'description' => 'Consultoria em 3x',
            'payer_name' => 'Fernanda Lima',
            'due_on' => $due->toDateString(),
            'payment_mode' => 'parcelado',
            'installments_count' => 3,
        ])->assertRedirect();

        $charge = $this->user->charges()->with('installments')->firstOrFail();
        $this->assertSame(3, $charge->installments_count);
        $this->assertCount(3, $charge->installments);
        $this->assertSame([3333, 3333, 3334], $charge->installments->pluck('amount_cents')->all());
        $this->assertSame(
            [$due->toDateString(), $due->copy()->addMonthNoOverflow()->toDateString(), $due->copy()->addMonthsNoOverflow(2)->toDateString()],
            $charge->installments->map(fn (Installment $i) => $i->due_on->toDateString())->all(),
        );
        $this->assertCount(3, $charge->installments->pluck('txid')->unique());
        foreach ($charge->installments as $inst) {
            $this->assertStringContainsString($inst->txid, $inst->payload);
            $this->assertSame(Installment::OPEN, $inst->status);
        }
    }

    public function test_create_installment_rejects_invalid_count_or_too_small_amount(): void
    {
        $base = ['description' => 'Teste', 'payer_name' => 'João', 'due_on' => now()->toDateString(), 'payment_mode' => 'parcelado'];
        $this->actingAs($this->user)->post('/cobrancas', $base + ['amount' => '50,00', 'installments_count' => 13])->assertSessionHasErrors('installments_count');
        $this->actingAs($this->user)->post('/cobrancas', $base + ['amount' => '2,00', 'installments_count' => 3])->assertSessionHasErrors('amount');
        $this->assertSame(0, Charge::count());
    }

    public function test_pay_installment_by_txid_is_idempotent_and_only_quits_charge_when_all_paid(): void
    {
        $charge = app(ChargeService::class)->create($this->user, [
            'amount_cents' => 30000, 'description' => 'Site', 'payer_name' => 'Ana',
            'due_on' => now()->toDateString(), 'installments_count' => 3,
        ]);
        $insts = $charge->installments()->get();
        $reconciler = app(Reconciler::class);

        // Paga parcela 1
        $res = $reconciler->apply($this->user, ['event_id' => 'e-1', 'txid' => $insts[0]->txid, 'amount_cents' => 10000], 'webhook');
        $this->assertSame(PaymentEvent::MATCHED, $res['event']->result);
        $this->assertSame(Installment::PAID, $insts[0]->fresh()->status);
        $this->assertSame(Installment::OPEN, $insts[1]->fresh()->status);
        $this->assertSame(Charge::PARTIAL, $charge->fresh()->status);
        $this->assertSame(10000, $charge->fresh()->paid_amount_cents);
        $this->assertSame(20000, $charge->fresh()->remainingCents());

        // Replay idempotente
        $replay = $reconciler->apply($this->user, ['event_id' => 'e-1', 'txid' => $insts[0]->txid, 'amount_cents' => 10000], 'webhook');
        $this->assertTrue($replay['replay']);
        $this->assertSame(10000, $charge->fresh()->paid_amount_cents);

        // Novo evento na parcela já paga vira duplicado
        $dup = $reconciler->apply($this->user, ['event_id' => 'e-dup', 'txid' => $insts[0]->txid, 'amount_cents' => 10000], 'webhook');
        $this->assertSame(PaymentEvent::DUPLICATE, $dup['event']->result);

        // Paga parcelas 2 e 3 -> quita a cobrança
        $reconciler->apply($this->user, ['event_id' => 'e-2', 'txid' => $insts[1]->txid, 'amount_cents' => 10000], 'webhook');
        $this->assertSame(Charge::PARTIAL, $charge->fresh()->status);
        $reconciler->apply($this->user, ['event_id' => 'e-3', 'txid' => $insts[2]->txid, 'amount_cents' => 10000], 'webhook');
        $this->assertSame(Charge::PAID, $charge->fresh()->status);
        $this->assertSame(30000, $charge->fresh()->paid_amount_cents);
    }

    public function test_partial_payments_accumulate_and_quit_when_sum_reaches_total(): void
    {
        $charge = app(ChargeService::class)->create($this->user, [
            'amount_cents' => 20000, 'description' => 'Consultoria', 'payer_name' => 'Carlos',
            'due_on' => now()->toDateString(),
        ]);

        // Pagador gera QR parcial de R$ 80,00 pela ficha pública
        $this->post('/p/'.$charge->public_token.'/parcial', ['amount' => '80,00'])->assertRedirect();
        $p1 = ChargePayment::firstOrFail();
        $this->assertSame(8000, $p1->amount_cents);
        $this->assertSame(ChargePayment::PENDING, $p1->status);

        // Paga 1ª parcial
        $reconciler = app(Reconciler::class);
        $out1 = $reconciler->apply($this->user, ['event_id' => 'p-1', 'txid' => $p1->txid, 'amount_cents' => 8000], 'webhook');
        $this->assertSame(PaymentEvent::MATCHED, $out1['event']->result);
        $this->assertSame(Charge::PARTIAL, $charge->fresh()->status);
        $this->assertSame(8000, $charge->fresh()->paid_amount_cents);
        $this->assertSame(12000, $charge->fresh()->remainingCents());

        // Valida limite máximo (não pode gerar parcial maior que o restante)
        $this->post('/p/'.$charge->public_token.'/parcial', ['amount' => '150,00'])->assertSessionHasErrors('amount');
        $this->post('/p/'.$charge->public_token.'/parcial', ['amount' => '0,50'])->assertSessionHasErrors('amount');

        // Gera 2ª parcial do restante (R$ 120,00) e quita
        $this->post('/p/'.$charge->public_token.'/parcial', ['amount' => '120,00'])->assertRedirect();
        $p2 = ChargePayment::orderByDesc('id')->firstOrFail();
        $reconciler->apply($this->user, ['event_id' => 'p-2', 'txid' => $p2->txid, 'amount_cents' => 12000], 'webhook');

        $this->assertSame(Charge::PAID, $charge->fresh()->status);
        $this->assertSame(20000, $charge->fresh()->paid_amount_cents);
        $this->assertSame(0, $charge->fresh()->remainingCents());

        // Comprovante de pagamento parcial HTML + PDF
        $this->get("/p/{$charge->public_token}/pagamento/{$p1->public_token}/recibo")->assertOk()->assertSee('R$ 80,00');
        $pdf = $this->get("/p/{$charge->public_token}/pagamento/{$p1->public_token}/recibo.pdf");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_installment_divergent_payment_goes_to_reconciliation_and_accept_partial_does_not_quit(): void
    {
        $charge = app(ChargeService::class)->create($this->user, [
            'amount_cents' => 20000, 'description' => 'Projeto', 'payer_name' => 'Lia',
            'due_on' => now()->toDateString(), 'installments_count' => 2,
        ]);
        $inst1 = $charge->installments()->where('number', 1)->firstOrFail();
        $reconciler = app(Reconciler::class);

        $out = $reconciler->apply($this->user, ['event_id' => 'div-1', 'txid' => $inst1->txid, 'amount_cents' => 4000], 'webhook');
        $this->assertSame(PaymentEvent::DIFFERENT, $out['event']->result);
        $this->assertSame(Installment::OPEN, $inst1->fresh()->status);

        // Aceitar diferença menor que o valor da parcela vira parcial, nunca quitação
        $this->assertTrue($reconciler->acceptDifference($out['event']));
        $this->assertSame(Installment::PARTIAL, $inst1->fresh()->status);
        $this->assertSame(4000, $inst1->fresh()->paid_amount_cents);
        $this->assertSame(6000, $inst1->fresh()->remainingCents());
        $this->assertSame(Charge::PARTIAL, $charge->fresh()->status);
        $this->assertSame(4000, $charge->fresh()->paid_amount_cents);

        // Recibo da parcela ainda retorna 404 enquanto não quitada
        $this->get("/p/{$charge->public_token}/parcela/1/recibo")->assertNotFound();
        $this->get("/p/{$charge->public_token}/parcela/1/recibo.pdf")->assertNotFound();

        // Pagar o restante (6000) quita a parcela e libera recibo
        $out2 = $reconciler->apply($this->user, ['event_id' => 'div-2', 'txid' => $inst1->txid, 'amount_cents' => 6000], 'webhook');
        $this->assertSame(PaymentEvent::MATCHED, $out2['event']->result);
        $this->assertSame(Installment::PAID, $inst1->fresh()->status);
        $this->get("/p/{$charge->public_token}/parcela/1/recibo")->assertOk()->assertSee('Parcela 1 de 2');
        $pdf = $this->get("/p/{$charge->public_token}/parcela/1/recibo.pdf");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_duplicate_preserves_installments_count_with_new_due_dates(): void
    {
        $src = app(ChargeService::class)->create($this->user, [
            'amount_cents' => 30000, 'description' => 'Plano', 'payer_name' => 'Marcos',
            'due_on' => now()->toDateString(), 'installments_count' => 3,
        ]);

        $this->actingAs($this->user)->post("/cobrancas/{$src->id}/duplicar")->assertRedirect();
        $copy = Charge::where('seq', 2)->with('installments')->firstOrFail();
        $this->assertSame(3, $copy->installments_count);
        $this->assertCount(3, $copy->installments);
        $this->assertTrue($copy->due_on->isSameDay(now()->addDays(7)));
    }

    public function test_merchant_pix_key_is_validated_and_used_in_new_charges(): void
    {
        $this->actingAs($this->user)->put('/configuracoes', [
            'merchant_name' => 'Studio Lua', 'merchant_city' => 'Curitiba', 'pix_key' => 'chave-invalida',
        ])->assertSessionHasErrors('pix_key');

        $this->actingAs($this->user)->put('/configuracoes', [
            'merchant_name' => 'Studio Lua', 'merchant_city' => 'Curitiba', 'pix_key' => 'pagamentos@studiolua.example',
        ])->assertSessionHas('toast');

        $charge = app(ChargeService::class)->create($this->user->fresh(), [
            'amount_cents' => 5000, 'description' => 'Logo', 'payer_name' => 'Pedro', 'due_on' => now()->toDateString(),
        ]);
        $this->assertStringContainsString('pagamentos@studiolua.example', $charge->payload);
    }
}
