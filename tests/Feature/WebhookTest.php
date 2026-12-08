<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\ChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Charge $charge;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->charge = app(ChargeService::class)->create($this->user, ['amount_cents' => 2500, 'description' => 'Consultoria', 'payer_name' => 'Marina', 'due_on' => now()->toDateString()]);
    }

    /** @param array<string, mixed> $body */
    private function send(array $body, ?string $secret = null, ?int $ts = null, ?string $token = null)
    {
        $json = json_encode($body);
        $ts ??= time();
        $sig = hash_hmac('sha256', $ts.'.'.$json, $secret ?? $this->user->webhook_secret);

        return $this->call('POST', '/webhooks/pix/'.($token ?? $this->user->webhook_token), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_QUITA_SIGNATURE' => "t={$ts},v1={$sig}",
        ], $json);
    }

    /** @return array<string, mixed> */
    private function body(string $id = 'evt-1', ?int $cents = null): array
    {
        return ['event_id' => $id, 'txid' => $this->charge->txid, 'amount_cents' => $cents ?? 2500, 'payer_name' => 'Marina Costa'];
    }

    public function test_valid_signed_event_pays_the_charge(): void
    {
        $this->send($this->body())->assertOk()->assertJson(['result' => 'casou', 'replay' => false, 'charge' => 'QT-0001']);
        $c = $this->charge->fresh();
        $this->assertSame(Charge::PAID, $c->status);
        $this->assertSame('webhook', $c->paid_via);
    }

    public function test_replaying_the_same_event_is_idempotent(): void
    {
        $this->send($this->body())->assertOk();
        $this->send($this->body())->assertOk()->assertJson(['replay' => true, 'result' => 'casou']);
        $this->assertSame(1, PaymentEvent::count());
    }

    public function test_second_event_for_a_paid_charge_is_flagged_not_applied(): void
    {
        $this->send($this->body('evt-1'))->assertOk();
        $this->send($this->body('evt-2', 9900))->assertOk()->assertJson(['result' => 'ja_paga']);
        $this->assertSame(2500, $this->charge->fresh()->paid_amount_cents);
    }

    public function test_different_amount_stays_pending_until_the_owner_accepts(): void
    {
        $this->send($this->body('evt-1', 2000))->assertOk()->assertJson(['result' => 'valor_diferente']);
        $this->assertSame(Charge::OPEN, $this->charge->fresh()->status);

        $event = PaymentEvent::firstOrFail();
        $this->actingAs($this->user)->post("/conferencia/{$event->id}/aceitar")->assertSessionHas('toast');
        // Valor menor que o total vira baixa parcial, nunca quitação.
        $this->assertSame(Charge::PARTIAL, $this->charge->fresh()->status);
        $this->assertSame(2000, $this->charge->fresh()->paid_amount_cents);
        $this->assertSame(500, $this->charge->fresh()->remainingCents());
        $this->assertSame('aceito', $event->fresh()->result);
    }

    public function test_unknown_txid_is_recorded_without_touching_charges(): void
    {
        $body = ['txid' => 'QUITANAOEXISTE00000000001'] + $this->body();
        $this->send($body)->assertOk()->assertJson(['result' => 'sem_cobranca', 'charge' => null]);
        $this->assertSame(Charge::OPEN, $this->charge->fresh()->status);
    }

    public function test_rejects_bad_signature_stale_timestamp_unknown_token_and_missing_header(): void
    {
        $this->send($this->body(), 'segredo-errado')->assertUnauthorized();
        $this->send($this->body(), null, time() - 3600)->assertUnauthorized();
        $this->send($this->body(), null, null, 'token-que-nao-existe')->assertUnauthorized();
        $this->postJson('/webhooks/pix/'.$this->user->webhook_token, $this->body())->assertUnauthorized();
        $this->assertSame(Charge::OPEN, $this->charge->fresh()->status);
        $this->assertSame(0, PaymentEvent::count());
    }

    public function test_rejects_invalid_payload(): void
    {
        $this->send(['event_id' => 'x'])->assertStatus(422);
        $this->send($this->body('e', 0))->assertStatus(422);
    }

    public function test_events_of_one_user_never_touch_another_users_charge(): void
    {
        $other = User::factory()->create();
        $json = json_encode($this->body());
        $sig = hash_hmac('sha256', time().'.'.$json, $other->webhook_secret);
        $this->call('POST', '/webhooks/pix/'.$other->webhook_token, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_QUITA_SIGNATURE' => 't='.time().",v1={$sig}",
        ], $json)->assertOk()->assertJson(['result' => 'sem_cobranca']);
        $this->assertSame(Charge::OPEN, $this->charge->fresh()->status);
    }

    public function test_demo_endpoint_needs_enabled_flag_token_and_known_txid(): void
    {
        config(['quita.demo_token' => '']);
        $this->postJson('/demo/pago', ['txid' => $this->charge->txid])->assertNotFound();

        config(['quita.demo_token' => 'tok-demo']);
        $this->postJson('/demo/pago', ['txid' => $this->charge->txid])->assertUnauthorized();
        $this->postJson('/demo/pago', ['txid' => $this->charge->txid], ['X-Demo-Token' => 'errado'])->assertUnauthorized();
        $this->postJson('/demo/pago', ['txid' => 'NAOEXISTE'], ['X-Demo-Token' => 'tok-demo'])->assertNotFound();
        $this->postJson('/demo/pago', ['txid' => $this->charge->txid], ['X-Demo-Token' => 'tok-demo'])
            ->assertOk()->assertJson(['result' => 'casou', 'status' => 'paga']);

        config(['quita.demo' => false]);
        $this->postJson('/demo/pago', ['txid' => $this->charge->txid], ['X-Demo-Token' => 'tok-demo'])->assertNotFound();
    }

    public function test_public_ficha_and_receipt(): void
    {
        $this->get('/p/'.$this->charge->public_token)->assertOk()->assertSee($this->charge->payload)->assertSee('Demonstração com QR de fixture');
        $this->get('/p/'.$this->charge->public_token.'/recibo')->assertNotFound();
        $this->get('/p/token-invalido')->assertNotFound();

        $this->send($this->body())->assertOk();
        $this->get('/p/'.$this->charge->public_token)->assertOk()->assertSee('Quitado')->assertDontSee($this->charge->payload);
        $this->get('/p/'.$this->charge->public_token.'/recibo')->assertOk()->assertSee('Recibo de pagamento')->assertSee($this->charge->txid);
    }
}
