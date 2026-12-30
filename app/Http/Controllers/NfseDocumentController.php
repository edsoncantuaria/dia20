<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteNfseDocumentRequest;
use App\Models\Business;
use App\Models\NfseDocument;
use App\Services\NfseOrganizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NfseDocumentController extends Controller
{
    public function store(Request $request, Business $business, NfseOrganizer $organizer): RedirectResponse
    {
        $this->authorize('update', $business);

        $request->validate([
            'xml' => ['required', 'file', 'max:2048'],
        ], [
            'xml.required' => __('Selecione o arquivo XML da NFS-e.'),
            'xml.max' => __('O XML passa de 2 MB.'),
        ]);

        $file = $request->file('xml');
        $xml = (string) file_get_contents($file->getRealPath());

        if (! str_ends_with(mb_strtolower($file->getClientOriginalName()), '.xml')
            && ! str_contains(ltrim($xml), '<')) {
            return back()->withErrors(['xml' => __('Envie o arquivo XML da NFS-e emitida.')]);
        }

        ['document' => $document, 'duplicate' => $duplicate] = $organizer->organize(
            $business,
            $file->getClientOriginalName(),
            $xml,
        );

        $message = match (true) {
            $duplicate => __('Este XML já estava organizado.'),
            $document->isOrganizada() => __('NFS-e organizada e somada ao faturamento do mês.'),
            default => __('XML guardado em “revisar”: complete os dados para organizar.'),
        };

        return redirect()
            ->route('invoices.documents.show', ['business' => $business, 'document' => $document])
            ->with('status', $message);
    }

    public function show(Business $business, NfseDocument $document): View
    {
        $this->authorize('view', $business);
        $this->ensureBelongs($business, $document);

        return view('invoices.show', [
            'business' => $business,
            'document' => $document->load('revenue'),
        ]);
    }

    public function complete(
        CompleteNfseDocumentRequest $request,
        Business $business,
        NfseDocument $document,
        NfseOrganizer $organizer,
    ): RedirectResponse {
        $this->authorize('update', $business);
        $this->ensureBelongs($business, $document);

        $organizer->complete($business, $document, $request->validatedData());

        return redirect()
            ->route('invoices.documents.show', ['business' => $business, 'document' => $document])
            ->with('status', __('Nota organizada e somada ao faturamento do mês.'));
    }

    public function downloadXml(Business $business, NfseDocument $document): Response
    {
        $this->authorize('view', $business);
        $this->ensureBelongs($business, $document);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $document->original_filename) ?: 'nfse.xml';
        if (! str_ends_with(mb_strtolower($filename), '.xml')) {
            $filename .= '.xml';
        }

        return response((string) $document->xml_content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function destroy(Business $business, NfseDocument $document): RedirectResponse
    {
        $this->authorize('update', $business);
        $this->ensureBelongs($business, $document);

        if ($document->revenue_created) {
            $document->revenue?->delete();
        }
        $document->delete();

        return redirect()
            ->route('invoices.index', $business)
            ->with('status', __('Registro da NFS-e removido.'));
    }

    private function ensureBelongs(Business $business, NfseDocument $document): void
    {
        abort_unless($document->business_id === $business->id, 404);
    }
}
