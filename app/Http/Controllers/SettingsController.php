<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'webhookUrl' => route('webhooks.pix', $user->webhook_token),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'merchant_name' => ['required', 'string', 'max:25'],
            'merchant_city' => ['required', 'string', 'max:15'],
        ]);
        $request->user()->update($data);

        return back()->with('toast', 'Dados do recebedor salvos. Valem para as próximas fichas.');
    }

    public function rotateWebhook(Request $request): RedirectResponse
    {
        $request->user()->update([
            'webhook_token' => Str::random(32),
            'webhook_secret' => Str::random(48),
        ]);

        return back()->with('toast', 'Endereço e segredo do webhook renovados. Atualize o emissor dos avisos.');
    }
}
