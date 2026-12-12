<?php

namespace Database\Seeders;

use App\Models\Charge;
use App\Models\User;
use App\Services\ChargeService;
use App\Services\Reconciler;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Dados de demonstração. A senha só existe aqui e no README, nunca na interface. */
class DatabaseSeeder extends Seeder
{
    public function run(ChargeService $charges, Reconciler $reconciler): void
    {
        $user = User::create([
            'name' => 'Rafael Oliveira',
            'email' => 'demo@nulva.example',
            'merchant_name' => 'Rafael Oliveira Design',
            'merchant_city' => 'SAO PAULO',
            'password' => Hash::make('nulva-demo-2026'),
        ]);

        $rows = [
            ['Marina Costa', 'Consultoria de 1 hora', 2500, 0],
            ['Bruno Tavares', 'Identidade visual, parcela 2', 65000, 14],
            ['Ateliê Lume', 'Ensaio fotográfico de produtos', 38000, 3],
            ['Carla Mendes', 'Revisão de contrato', 15000, -6],
            ['Padaria Central', 'Manutenção de cardápio digital', 22000, -2],
            ['Studio Nove', 'Landing page', 56500, 21],
            ['Diego Freitas', 'Manutenção mensal do site', 18000, 7],
            ['Helena Prado', 'Ajustes no catálogo', 18000, 10],
        ];

        $made = [];
        foreach ($rows as [$payer, $desc, $cents, $days]) {
            $made[] = $charges->create($user, [
                'amount_cents' => $cents, 'description' => $desc, 'payer_name' => $payer,
                'due_on' => now()->addDays($days)->toDateString(),
            ]);
        }

        // Ateliê Lume pagou o valor exato; Padaria Central pagou valor diferente (fica pendente na conferência).
        $reconciler->apply($user, ['event_id' => 'seed-1', 'txid' => $made[2]->txid, 'amount_cents' => 38000, 'payer_name' => 'Ateliê Lume'], 'webhook');
        $reconciler->apply($user, ['event_id' => 'seed-2', 'txid' => $made[4]->txid, 'amount_cents' => 20000, 'payer_name' => 'Padaria Central'], 'webhook');
        $reconciler->apply($user, ['event_id' => 'seed-3', 'txid' => 'NULVADESCONHECIDO0000001', 'amount_cents' => 7000, 'payer_name' => 'Pagador sem cobrança'], 'webhook');

        // Cobrança parcelada em 3x com a 1ª parcela já quitada.
        $parcelada = $charges->create($user, [
            'amount_cents' => 90000,
            'description' => 'Projeto de marca completa',
            'payer_name' => 'Fernanda Lima',
            'due_on' => now()->addDays(5)->toDateString(),
            'installments_count' => 3,
        ]);
        $primeira = $parcelada->installments()->where('number', 1)->firstOrFail();
        $reconciler->apply($user, ['event_id' => 'seed-4', 'txid' => $primeira->txid, 'amount_cents' => $primeira->amount_cents, 'payer_name' => 'Fernanda Lima'], 'webhook');

        // Cobrança à vista com pagamento parcial já registrado (R$ 150,00 de R$ 400,00).
        $parcial = $charges->create($user, [
            'amount_cents' => 40000,
            'description' => 'Revisão de site institucional',
            'payer_name' => 'Oficina Sul',
            'due_on' => now()->addDays(12)->toDateString(),
        ]);
        $qrParcial = $charges->createPartialPayment($parcial, 15000);
        $reconciler->apply($user, ['event_id' => 'seed-5', 'txid' => $qrParcial->txid, 'amount_cents' => 15000, 'payer_name' => 'Oficina Sul'], 'webhook');

        // Última cobrança aberta simples no topo da lista para demonstração rápida.
        $charges->create($user, [
            'amount_cents' => 19000,
            'description' => 'Acompanhamento mensal',
            'payer_name' => 'Lucas Almeida',
            'due_on' => now()->addDays(9)->toDateString(),
        ]);

        Charge::query()->where('status', Charge::OPEN)->whereDate('due_on', '<', now()->toDateString())->each(fn (Charge $c) => $c->expire());
    }
}
