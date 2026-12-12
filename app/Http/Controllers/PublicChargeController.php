<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Installment;
use App\Services\ChargeService;
use App\Services\Reconciler;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** Página que o pagador abre pelo link: ficha com QR, parcelas, pagamento parcial e recibos. */
class PublicChargeController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $charge = $this->find($token);
        $selectedInstallment = $this->resolveSelectedInstallment($charge, $request->query('parcela'));

        $activePartial = null;
        $partialToken = $request->query('parcial');
        if (is_string($partialToken) && $partialToken !== '') {
            $activePartial = $charge->payments()
                ->where('public_token', $partialToken)
                ->where('status', ChargePayment::PENDING)
                ->first();
            if ($activePartial !== null && $activePartial->installment_id !== null) {
                $selectedInstallment = $charge->installments->firstWhere('id', $activePartial->installment_id) ?? $selectedInstallment;
            }
        }

        return view('public.ficha', [
            'charge' => $charge,
            'selectedInstallment' => $selectedInstallment,
            'activePartial' => $activePartial,
        ]);
    }

    public function createPartial(Request $request, string $token, ChargeService $service): RedirectResponse
    {
        $charge = $this->find($token);
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'installment_number' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $installment = null;
        if ($charge->isInstallment()) {
            $number = (int) ($data['installment_number'] ?? 0);
            $installment = $charge->installments->firstWhere('number', $number);
            if ($installment === null) {
                throw ValidationException::withMessages(['amount' => 'Escolha uma parcela válida para pagar parte.']);
            }
        }

        $cents = Money::parse($data['amount']);
        $remaining = $installment !== null ? $installment->remainingCents() : $charge->remainingCents();
        if ($cents === null || $cents < 100 || $cents > $remaining) {
            throw ValidationException::withMessages([
                'amount' => 'Informe um valor entre R$ 1,00 e '.Money::format($remaining).'.',
            ]);
        }

        try {
            $partial = $service->createPartialPayment($charge, $cents, $installment);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $params = ['token' => $charge->public_token, 'parcial' => $partial->public_token];
        if ($installment !== null) {
            $params['parcela'] = $installment->number;
        }

        return redirect()->route('public.ficha', $params);
    }

    /** Simula pagamento do QR exibido na ficha pública (somente em modo demo). */
    public function simulate(Request $request, string $token, Reconciler $reconciler): RedirectResponse
    {
        abort_unless(config('nulva.demo'), 404);
        $charge = $this->find($token);
        $txid = (string) $request->input('txid', '');

        $amountCents = null;
        $redirectParams = ['token' => $charge->public_token];

        $partial = $charge->payments()->where('txid', $txid)->where('status', ChargePayment::PENDING)->first();
        if ($partial !== null) {
            $amountCents = $partial->amount_cents;
            if ($partial->installment !== null) {
                $redirectParams['parcela'] = $partial->installment->number;
            }
        } elseif ($charge->isInstallment()) {
            $inst = $charge->installments->firstWhere('txid', $txid);
            if ($inst !== null && $inst->remainingCents() > 0) {
                $amountCents = $inst->remainingCents();
                $redirectParams['parcela'] = $inst->number;
            }
        } elseif ($txid === $charge->txid && $charge->remainingCents() > 0) {
            $amountCents = $charge->remainingCents();
        }

        if ($amountCents === null) {
            return redirect()->route('public.ficha', $redirectParams);
        }

        $reconciler->apply($charge->user, [
            'event_id' => 'demo-'.bin2hex(random_bytes(8)),
            'txid' => $txid,
            'amount_cents' => $amountCents,
            'payer_name' => $charge->payer_name,
        ], 'demo');

        return redirect()->route('public.ficha', $redirectParams)->with('toast', 'Pagamento simulado (demo). Nenhum dinheiro real.');
    }

    public function receipt(string $token): View
    {
        $charge = $this->find($token);
        abort_unless($charge->status === Charge::PAID, 404);

        return view('public.recibo', $this->chargeReceiptData($charge));
    }

    public function pdf(string $token): Response
    {
        $charge = $this->find($token);
        abort_unless($charge->status === Charge::PAID, 404);

        return Pdf::loadView('pdf.recibo', $this->chargeReceiptData($charge))
            ->setPaper('a5')
            ->download('recibo-'.$charge->code().'.pdf');
    }

    public function installmentReceipt(string $token, int $number): View
    {
        $charge = $this->find($token);
        $installment = $charge->installments->firstWhere('number', $number);
        abort_unless($installment !== null && $installment->status === Installment::PAID, 404);

        return view('public.recibo', $this->installmentReceiptData($charge, $installment));
    }

    public function installmentPdf(string $token, int $number): Response
    {
        $charge = $this->find($token);
        $installment = $charge->installments->firstWhere('number', $number);
        abort_unless($installment !== null && $installment->status === Installment::PAID, 404);

        return Pdf::loadView('pdf.recibo', $this->installmentReceiptData($charge, $installment))
            ->setPaper('a5')
            ->download('recibo-'.$charge->code().'-parcela-'.$installment->number.'.pdf');
    }

    public function paymentReceipt(string $token, string $paymentToken): View
    {
        $charge = $this->find($token);
        $payment = $charge->payments()->where('public_token', $paymentToken)->where('status', ChargePayment::PAID)->first();
        abort_unless($payment !== null, 404);

        return view('public.recibo', $this->paymentReceiptData($charge, $payment));
    }

    public function paymentPdf(string $token, string $paymentToken): Response
    {
        $charge = $this->find($token);
        $payment = $charge->payments()->where('public_token', $paymentToken)->where('status', ChargePayment::PAID)->first();
        abort_unless($payment !== null, 404);

        return Pdf::loadView('pdf.recibo', $this->paymentReceiptData($charge, $payment))
            ->setPaper('a5')
            ->download('comprovante-'.$charge->code().'-'.$payment->id.'.pdf');
    }

    private function find(string $token): Charge
    {
        return Charge::query()
            ->with([
                'user',
                'installments',
                'payments' => fn ($q) => $q->where('status', ChargePayment::PAID)->with('installment')->orderByDesc('paid_at')->orderByDesc('id'),
            ])
            ->where('public_token', $token)
            ->firstOrFail();
    }

    private function resolveSelectedInstallment(Charge $charge, mixed $queryNumber): ?Installment
    {
        if (! $charge->isInstallment() || $charge->installments->isEmpty()) {
            return null;
        }
        if (is_numeric($queryNumber)) {
            $found = $charge->installments->firstWhere('number', (int) $queryNumber);
            if ($found !== null) {
                return $found;
            }
        }

        return $charge->installments->first(fn (Installment $inst) => $inst->status !== Installment::PAID)
            ?? $charge->installments->first();
    }

    /** @return array<string, mixed> */
    private function chargeReceiptData(Charge $charge): array
    {
        return [
            'charge' => $charge,
            'receiptTitle' => 'Recibo de pagamento · '.$charge->code(),
            'receiptSubtitle' => 'Pago e conferido',
            'receiptStamp' => 'QUITADO',
            'receiptAmountCents' => $charge->paidCents(),
            'receiptExpectedCents' => $charge->amount_cents,
            'receiptExpectedLabel' => 'Valor da cobrança',
            'receiptPaidAt' => $charge->paid_at,
            'receiptTxid' => $charge->txid,
            'receiptPdfUrl' => route('public.recibo.pdf', $charge->public_token),
            'receiptDetail' => $charge->isInstallment() ? $charge->description.' ('.$charge->installments_count.' parcelas quitadas)' : $charge->description,
            'receiptRemainingCents' => 0,
        ];
    }

    /** @return array<string, mixed> */
    private function installmentReceiptData(Charge $charge, Installment $installment): array
    {
        return [
            'charge' => $charge,
            'receiptTitle' => "Recibo da parcela {$installment->number}/{$charge->installments_count} · {$charge->code()}",
            'receiptSubtitle' => 'Parcela paga e conferida',
            'receiptStamp' => "PARCELA {$installment->number}/{$charge->installments_count}",
            'receiptAmountCents' => $installment->paid_amount_cents,
            'receiptExpectedCents' => $installment->amount_cents,
            'receiptExpectedLabel' => 'Valor da parcela',
            'receiptPaidAt' => $installment->paid_at,
            'receiptTxid' => $installment->txid,
            'receiptPdfUrl' => route('public.installment.recibo.pdf', [$charge->public_token, $installment->number]),
            'receiptDetail' => "{$charge->description} · Parcela {$installment->number} de {$charge->installments_count}",
            'receiptRemainingCents' => $charge->remainingCents(),
        ];
    }

    /** @return array<string, mixed> */
    private function paymentReceiptData(Charge $charge, ChargePayment $payment): array
    {
        $inst = $payment->installment;
        $ref = $inst !== null
            ? "{$charge->description} · Parcela {$inst->number} de {$charge->installments_count} (parcial)"
            : "{$charge->description} (pagamento parcial)";

        return [
            'charge' => $charge,
            'receiptTitle' => 'Comprovante de pagamento parcial · '.$charge->code(),
            'receiptSubtitle' => 'Pagamento parcial conferido',
            'receiptStamp' => 'PARCIAL',
            'receiptAmountCents' => $payment->amount_cents,
            'receiptExpectedCents' => $inst !== null ? $inst->amount_cents : $charge->amount_cents,
            'receiptExpectedLabel' => $inst !== null ? 'Valor da parcela' : 'Valor total da cobrança',
            'receiptPaidAt' => $payment->paid_at,
            'receiptTxid' => $payment->txid,
            'receiptPdfUrl' => route('public.payment.recibo.pdf', [$charge->public_token, $payment->public_token]),
            'receiptDetail' => $ref,
            'receiptRemainingCents' => $charge->remainingCents(),
        ];
    }
}
