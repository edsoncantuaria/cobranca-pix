<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Services\ChargeService;
use App\Services\Reconciler;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChargeController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('filtro'), ['abertas', 'pagas', 'vencidas'], true) ? (string) $request->query('filtro') : 'todas';
        $q = trim((string) $request->query('q', ''));
        $user = $request->user();

        $charges = $user->charges()
            ->withStatusNow($filter)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('payer_name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->orderByDesc('seq')
            ->paginate(15)
            ->withQueryString();

        $sum = fn (string $f) => (int) $user->charges()->withStatusNow($f)->sum('amount_cents');
        $count = fn (string $f) => $user->charges()->withStatusNow($f)->count();
        $monthStart = Carbon::now()->startOfMonth();

        return view('charges.index', [
            'charges' => $charges,
            'filter' => $filter,
            'q' => $q,
            'totals' => [
                'open' => ['cents' => $sum('abertas'), 'count' => $count('abertas')],
                'overdue' => ['cents' => $sum('vencidas'), 'count' => $count('vencidas')],
                'paidToday' => [
                    'cents' => (int) $user->charges()->where('status', Charge::PAID)->where('paid_at', '>=', Carbon::today())->sum('paid_amount_cents'),
                    'count' => $user->charges()->where('status', Charge::PAID)->where('paid_at', '>=', Carbon::today())->count(),
                ],
                'month' => (int) $user->charges()->where('status', Charge::PAID)->where('paid_at', '>=', $monthStart)->sum('paid_amount_cents'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('charges.create');
    }

    public function store(Request $request, ChargeService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'max:140'],
            'payer_name' => ['required', 'string', 'max:100'],
            'payer_contact' => ['nullable', 'string', 'max:120'],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'due_on.after_or_equal' => 'O vencimento não pode ser anterior a hoje.',
        ]);

        $cents = Money::parse($data['amount']);
        if ($cents === null || $cents < 100 || $cents > 99_999_999) {
            throw ValidationException::withMessages(['amount' => 'Informe um valor entre R$ 1,00 e R$ 999.999,99.']);
        }

        $charge = $service->create($request->user(), [
            'amount_cents' => $cents,
            'description' => $data['description'],
            'payer_name' => $data['payer_name'],
            'payer_contact' => $data['payer_contact'] ?? null,
            'due_on' => $data['due_on'],
        ]);

        return redirect()->route('charges.show', $charge)->with('toast', "Ficha {$charge->code()} gerada.");
    }

    public function show(Request $request, Charge $charge): View
    {
        $this->authorizeOwner($request, $charge);

        return view('charges.show', ['charge' => $charge->load('events')]);
    }

    public function destroy(Request $request, Charge $charge): RedirectResponse
    {
        $this->authorizeOwner($request, $charge);
        if ($charge->status === Charge::PAID) {
            return back()->withErrors(['charge' => 'Cobrança paga não pode ser apagada.']);
        }
        $code = $charge->code();
        $charge->delete();

        return redirect()->route('charges.index')->with('toast', "Cobrança {$code} apagada.");
    }

    /** Botão "Simular pagamento (demo)": mesmo caminho do webhook, valor exato ou divergente. */
    public function simulate(Request $request, Charge $charge, Reconciler $reconciler): RedirectResponse
    {
        abort_unless(config('quita.demo'), 404);
        $this->authorizeOwner($request, $charge);

        $cents = $request->boolean('diferente') ? max(100, intdiv($charge->amount_cents, 2)) : $charge->amount_cents;
        $reconciler->apply($request->user(), [
            'event_id' => 'demo-'.bin2hex(random_bytes(8)),
            'txid' => $charge->txid,
            'amount_cents' => $cents,
            'payer_name' => $charge->payer_name,
        ], 'demo');

        return redirect()->route('charges.show', $charge)->with('toast', $request->boolean('diferente')
            ? 'Pagamento de valor diferente simulado. Confira em Conferência.'
            : 'Pagamento simulado (demo). Nenhum dinheiro real.');
    }

    /** Nova ficha com os mesmos dados (valor, descrição, pagador), vencendo em 7 dias. */
    public function duplicate(Request $request, Charge $charge, ChargeService $service): RedirectResponse
    {
        $this->authorizeOwner($request, $charge);
        $copy = $service->create($request->user(), [
            'amount_cents' => $charge->amount_cents,
            'description' => $charge->description,
            'payer_name' => $charge->payer_name,
            'payer_contact' => $charge->payer_contact,
            'due_on' => Carbon::today()->addDays(7)->toDateString(),
        ]);

        return redirect()->route('charges.show', $copy)->with('toast', "Ficha {$copy->code()} criada a partir de {$charge->code()}, vencendo em 7 dias.");
    }

    private function authorizeOwner(Request $request, Charge $charge): void
    {
        abort_unless($charge->user_id === $request->user()->id, 404);
    }
}
