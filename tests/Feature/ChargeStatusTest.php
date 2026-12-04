<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\User;
use App\Services\ChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ChargeStatusTest extends TestCase
{
    use RefreshDatabase;

    private function charge(string $due = 'today'): Charge
    {
        return app(ChargeService::class)->create(User::factory()->create(), [
            'amount_cents' => 2500, 'description' => 'Consultoria', 'payer_name' => 'Marina', 'due_on' => now()->modify($due)->toDateString(),
        ]);
    }

    public function test_new_charge_is_open_with_txid_code_and_valid_payload(): void
    {
        $c = $this->charge();
        $this->assertSame(Charge::OPEN, $c->status);
        $this->assertSame('QT-0001', $c->code());
        $this->assertSame(25, strlen($c->txid));
        $this->assertStringContainsString($c->txid, $c->payload);
        $this->assertStringContainsString('540525.00', $c->payload);
    }

    public function test_sequence_is_per_user(): void
    {
        $a = $this->charge();
        $b = $this->charge();
        $this->assertSame('QT-0001', $a->code());
        $this->assertSame('QT-0001', $b->code());
        $this->assertSame('QT-0002', app(ChargeService::class)->create($a->user, [
            'amount_cents' => 100, 'description' => 'x', 'payer_name' => 'y', 'due_on' => now()->toDateString(),
        ])->code());
    }

    public function test_open_to_paid_is_idempotent(): void
    {
        $c = $this->charge();
        $this->assertTrue($c->markPaid(2500, 'demo'));
        $this->assertSame(Charge::PAID, $c->fresh()->status);
        $this->assertFalse($c->markPaid(9999, 'webhook'), 'segunda baixa não muda nada');
        $this->assertSame(2500, $c->fresh()->paid_amount_cents);
    }

    public function test_open_expires_and_late_payment_is_still_allowed(): void
    {
        $c = $this->charge('-2 days');
        $this->assertSame(Charge::EXPIRED, $c->statusNow(), 'aberta vencida conta como expirada');
        $this->assertTrue($c->expire());
        $this->assertFalse($c->expire(), 'expirar duas vezes não faz nada');
        $this->assertTrue($c->canTransitionTo(Charge::PAID));
        $this->assertTrue($c->markPaid(2500, 'webhook'));
    }

    public function test_paid_is_final(): void
    {
        $c = $this->charge();
        $c->markPaid(2500, 'demo');
        $this->assertFalse($c->canTransitionTo(Charge::OPEN));
        $this->assertFalse($c->canTransitionTo(Charge::EXPIRED));
        $this->assertFalse($c->expire());
    }

    public function test_invalid_transition_throws(): void
    {
        $c = $this->charge();
        $c->forceFill(['status' => 'cancelada'])->save();
        $this->expectException(LogicException::class);
        $c->markPaid(2500, 'demo');
    }

    public function test_expire_overdue_command_only_touches_overdue_open_charges(): void
    {
        $old = $this->charge('-3 days');
        $future = $this->charge('+3 days');
        $this->artisan('quita:expirar')->assertExitCode(0);
        $this->assertSame(Charge::EXPIRED, $old->fresh()->status);
        $this->assertSame(Charge::OPEN, $future->fresh()->status);
    }
}
