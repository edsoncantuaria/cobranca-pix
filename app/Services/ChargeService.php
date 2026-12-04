<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\User;
use App\Support\PixBrCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChargeService
{
    /**
     * @param  array{amount_cents:int, description:string, payer_name:string, payer_contact?:?string, due_on:string}  $data
     */
    public function create(User $user, array $data): Charge
    {
        return DB::transaction(function () use ($user, $data) {
            $seq = ((int) Charge::withTrashed()->where('user_id', $user->id)->max('seq')) + 1;
            $txid = 'QUITA'.strtoupper(Str::random(20));

            return Charge::create([
                'user_id' => $user->id,
                'seq' => $seq,
                'amount_cents' => $data['amount_cents'],
                'description' => trim($data['description']),
                'payer_name' => trim($data['payer_name']),
                'payer_contact' => ($data['payer_contact'] ?? null) ?: null,
                'due_on' => Carbon::parse($data['due_on'])->toDateString(),
                'status' => Charge::OPEN,
                'txid' => $txid,
                'public_token' => Str::random(32),
                'payload' => PixBrCode::generate(
                    (string) config('quita.pix_key'),
                    (string) ($user->merchant_name ?: $user->name),
                    (string) $user->merchant_city,
                    $data['amount_cents'],
                    $txid,
                ),
            ]);
        });
    }

    /** Marca como vencidas as cobranças abertas com vencimento anterior a hoje. */
    public function expireOverdue(): int
    {
        $count = 0;
        Charge::query()->where('status', Charge::OPEN)->whereDate('due_on', '<', Carbon::today())
            ->each(function (Charge $c) use (&$count) {
                $count += $c->expire() ? 1 : 0;
            });

        return $count;
    }
}
