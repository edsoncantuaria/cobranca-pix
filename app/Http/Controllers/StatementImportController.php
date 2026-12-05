<?php

namespace App\Http\Controllers;

use App\Services\Statement\StatementImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StatementImportController extends Controller
{
    public function form(): View
    {
        return view('reconciliation.import');
    }

    public function preview(Request $request, StatementImportService $import): RedirectResponse
    {
        $request->validate([
            'statement' => ['required', 'file', 'max:2048'],
        ], [
            'statement.required' => 'Escolha um arquivo de extrato para importar.',
            'statement.file' => 'O envio do arquivo falhou. Tente de novo.',
            'statement.max' => 'O arquivo é grande demais. O limite é 2 MB.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('statement');
        try {
            $preview = $import->buildPreview($request->user(), $file);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['statement' => $e->getMessage()]);
        } catch (\Throwable) {
            return back()->withInput()->withErrors(['statement' => 'Não foi possível ler o arquivo. Confira se é um extrato OFX ou CSV válido.']);
        }

        $request->session()->put(StatementImportService::SESSION_KEY, $preview);

        return redirect()->route('statement.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(StatementImportService::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'Envie um extrato para ver a prévia.');
        }

        return view('reconciliation.preview', [
            'preview' => $preview,
            'lines' => $preview['lines'],
            'summary' => $preview['summary'],
            'filename' => $preview['filename'] ?? 'extrato',
        ]);
    }

    public function apply(Request $request, StatementImportService $import): RedirectResponse
    {
        $preview = $request->session()->get(StatementImportService::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'A prévia expirou. Envie o extrato de novo.');
        }

        $toast = $import->apply(
            $request->user(),
            $preview,
            array_map('intval', (array) $request->input('lines', [])),
            (array) $request->input('choice', []),
        );
        $request->session()->forget(StatementImportService::SESSION_KEY);

        return redirect()->route('reconciliation.index')->with('toast', $toast);
    }

    public function example(string $file): BinaryFileResponse
    {
        $allowed = ['exemplo.ofx' => 'exemplo.ofx', 'exemplo.csv' => 'exemplo.csv'];
        $name = $allowed[$file] ?? null;
        abort_unless($name !== null, 404);
        $path = database_path('fixtures/extratos/'.$name);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => str_ends_with($name, '.csv') ? 'text/csv; charset=UTF-8' : 'application/x-ofx',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
