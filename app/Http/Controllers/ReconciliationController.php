<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Services\Reconciler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $events = $user->paymentEvents()->with('charge')->orderByDesc('received_at')->orderByDesc('id')->limit(50)->get();

        $todayEvents = $events->filter(fn (PaymentEvent $e) => $e->received_at->isToday());
        $expected = (int) $user->charges()->withStatusNow('pagas')->where('paid_at', '>=', Carbon::today())->sum('amount_cents');
        $received = (int) $todayEvents->sum('amount_cents');

        return view('reconciliation.index', [
            'events' => $events,
            'expected' => $expected,
            'received' => $received,
            'pendingCount' => $events->where('result', PaymentEvent::DIFFERENT)->count() + $events->where('result', PaymentEvent::UNKNOWN)->count(),
            'webhookUrl' => route('webhooks.pix', $user->webhook_token),
        ]);
    }

    public function accept(Request $request, PaymentEvent $event, Reconciler $reconciler): RedirectResponse
    {
        abort_unless($event->user_id === $request->user()->id, 404);
        $ok = $reconciler->acceptDifference($event);

        return back()->with('toast', $ok ? 'Diferença aceita: cobrança marcada como paga.' : 'Este recebimento não pode mais ser aceito.');
    }

    public function received(Request $request): View
    {
        $paid = $request->user()->charges()->where('status', Charge::PAID)->orderByDesc('paid_at')->paginate(20);

        return view('reconciliation.received', ['charges' => $paid]);
    }
}
