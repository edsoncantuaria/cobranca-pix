<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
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

    public function pdf(string $token): Response
    {
        $charge = $this->find($token);
        abort_unless($charge->status === Charge::PAID, 404);

        return Pdf::loadView('pdf.recibo', ['charge' => $charge])
            ->setPaper('a5')
            ->download('recibo-'.$charge->code().'.pdf');
    }

    private function find(string $token): Charge
    {
        return Charge::query()->with('user')->where('public_token', $token)->firstOrFail();
    }
}
