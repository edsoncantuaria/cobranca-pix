<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Installment;
use App\Services\Reconciler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemoPaymentController extends Controller
{
    /**
     * POST /demo/pago: simula o aviso de pagamento de uma cobrança, parcela ou parcial pelo txid.
     * Só existe com QUITA_DEMO=true e QUITA_DEMO_TOKEN definido (cabeçalho X-Demo-Token).
     */
    public function __invoke(Request $request, Reconciler $reconciler): JsonResponse
    {
        $token = (string) config('quita.demo_token');
        if (! config('quita.demo') || $token === '') {
            abort(404);
        }
        if (! hash_equals($token, (string) $request->header('X-Demo-Token'))) {
            return response()->json(['error' => 'token inválido'], 401);
        }

        $data = $request->validate([
            'txid' => ['required', 'string', 'max:40'],
            'amount_cents' => ['nullable', 'integer', 'min:1', 'max:99999999'],
        ]);

        $charge = null;
        $defaultCents = null;

        $partial = ChargePayment::query()->with('charge.user')->where('txid', $data['txid'])->first();
        if ($partial !== null) {
            $charge = $partial->charge;
            $defaultCents = $partial->amount_cents;
        } else {
            $installment = Installment::query()->with('charge.user')->where('txid', $data['txid'])->first();
            if ($installment !== null) {
                $charge = $installment->charge;
                $defaultCents = $installment->remainingCents() ?: $installment->amount_cents;
            } else {
                $charge = Charge::query()->with('user')->where('txid', $data['txid'])->first();
                $defaultCents = $charge?->remainingCents() ?: $charge?->amount_cents;
            }
        }

        if ($charge === null) {
            return response()->json(['error' => 'cobrança não encontrada'], 404);
        }

        $out = $reconciler->apply($charge->user, [
            'event_id' => 'demo-'.bin2hex(random_bytes(8)),
            'txid' => $data['txid'],
            'amount_cents' => (int) ($data['amount_cents'] ?? $defaultCents),
            'payer_name' => $charge->payer_name,
        ], 'demo');

        return response()->json([
            'result' => $out['event']->result,
            'charge' => $charge->code(),
            'status' => $charge->fresh()?->status,
        ]);
    }
}
