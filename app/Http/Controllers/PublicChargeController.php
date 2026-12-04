<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use Illuminate\View\View;

/** Página que o pagador abre pelo link: ficha com QR e, depois do pagamento, o recibo. */
class PublicChargeController extends Controller
{
    public function show(string $token): View
    {
        return view('public.ficha', ['charge' => $this->find($token)]);
    }

    public function receipt(string $token): View
    {
        $charge = $this->find($token);
        abort_unless($charge->status === Charge::PAID, 404);

        return view('public.recibo', ['charge' => $charge]);
    }

    private function find(string $token): Charge
    {
        return Charge::query()->with('user')->where('public_token', $token)->firstOrFail();
    }
}
