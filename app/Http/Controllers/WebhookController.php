<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\User;
use App\Services\Reconciler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WebhookController extends Controller
{
    /**
     * Aviso de pagamento assinado. Cabeçalho: X-Quita-Signature: t=<unix>,v1=<hmac_sha256("t.corpo", segredo)>.
     */
    public function pix(Request $request, string $token, Reconciler $reconciler): JsonResponse
    {
        $user = User::query()->where('webhook_token', $token)->first();
        if ($user === null || ! $this->validSignature($request, (string) $user->webhook_secret)) {
            return response()->json(['error' => 'assinatura inválida'], 401);
        }

        $v = Validator::make($request->json()->all(), [
            'event_id' => ['required', 'string', 'max:80'],
            'txid' => ['required', 'string', 'max:40'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:99999999'],
            'payer_name' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
        ]);
        if ($v->fails()) {
            return response()->json(['error' => 'payload inválido', 'fields' => $v->errors()], 422);
        }

        $out = $reconciler->apply($user, $v->validated(), 'webhook');

        return response()->json([
            'result' => $out['event']->result,
            'replay' => $out['replay'],
            'charge' => $out['event']->charge_id !== null ? Charge::find($out['event']->charge_id)?->code() : null,
        ]);
    }

    private function validSignature(Request $request, string $secret): bool
    {
        $header = (string) $request->header('X-Quita-Signature', '');
        if (! preg_match('/^t=(\d{10}),v1=([a-f0-9]{64})$/', $header, $m)) {
            return false;
        }
        if (abs(time() - (int) $m[1]) > (int) config('quita.webhook_tolerance')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $m[1].'.'.$request->getContent(), $secret), $m[2]);
    }
}
