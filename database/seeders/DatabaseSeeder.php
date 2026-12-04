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
            'email' => 'demo@quita.example',
            'merchant_name' => 'Rafael Oliveira Design',
            'merchant_city' => 'SAO PAULO',
            'password' => Hash::make('quita-demo-2026'),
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
        $reconciler->apply($user, ['event_id' => 'seed-3', 'txid' => 'QUITADESCONHECIDO0000001', 'amount_cents' => 7000, 'payer_name' => 'Pagador sem cobrança'], 'webhook');

        Charge::query()->where('status', Charge::OPEN)->whereDate('due_on', '<', now()->toDateString())->each(fn (Charge $c) => $c->expire());
    }
}
