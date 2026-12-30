<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Rules\Cnpj;
use App\Services\CnpjLookup;
use App\Services\CnpjLookupUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consulta de CNPJ arbitrário (cliente, fornecedor) fora do onboarding.
 * Histórico só da sessão: nada é gravado no banco. Fonte pública BrasilAPI,
 * sem chave paga; indisponibilidade vira aviso honesto, sem dado inventado.
 */
class CnpjConsultationController extends Controller
{
    private const HISTORY_KEY = 'cnpj_history';

    private const RESULT_KEY = 'cnpj_result';

    private const MAX_HISTORY = 10;

    public function index(Request $request, Business $business): View
    {
        $this->authorize('view', $business);

        return view('cnpj.index', [
            'business' => $business,
            'result' => $request->session()->get(self::RESULT_KEY),
            'history' => $request->session()->get(self::HISTORY_KEY, []),
            'consultedCnpj' => $request->session()->get('cnpj_consulted', ''),
        ]);
    }

    public function store(Request $request, Business $business, CnpjLookup $lookup): RedirectResponse
    {
        $this->authorize('view', $business);

        $request->validate([
            'cnpj' => ['required', 'string', 'max:18'],
        ], [
            'cnpj.required' => __('Informe o CNPJ para consultar.'),
        ]);

        $cnpj = (string) $request->input('cnpj');
        $back = redirect()->route('cnpj.consultation', $business)
            ->with('cnpj_consulted', $cnpj);

        if (! Cnpj::isValid($cnpj)) {
            return $back->withErrors(['cnpj' => __('O CNPJ informado é inválido. Confira os dígitos verificadores.')]);
        }

        try {
            $company = $lookup->find($cnpj);
        } catch (CnpjLookupUnavailable $e) {
            return $back->withErrors([
                'cnpj' => $e->getMessage().' '.__('A consulta usa a BrasilAPI (dados públicos da Receita); tente de novo em alguns minutos.'),
            ]);
        }

        if ($company === null) {
            return $back->withErrors(['cnpj' => __('CNPJ não encontrado na base pública da Receita Federal.')]);
        }

        $history = collect($request->session()->get(self::HISTORY_KEY, []))
            ->reject(fn (array $entry): bool => ($entry['cnpj'] ?? null) === $company['cnpj'])
            ->prepend([
                'cnpj' => $company['cnpj'],
                'razao_social' => $company['razao_social'],
                'situacao' => $company['situacao'],
                'cnae' => trim($company['cnae_codigo'].' '.$company['cnae_descricao']),
                'consulted_at' => CarbonImmutable::now('America/Sao_Paulo')->format('d/m/Y H:i'),
            ])
            ->take(self::MAX_HISTORY)
            ->values()
            ->all();

        $request->session()->put(self::HISTORY_KEY, $history);
        $request->session()->put(self::RESULT_KEY, $company);

        return $back->with('status', __('Consulta registrada no histórico da sessão.'));
    }

    public function clearHistory(Request $request, Business $business): RedirectResponse
    {
        $this->authorize('view', $business);

        $request->session()->forget([self::HISTORY_KEY, self::RESULT_KEY, 'cnpj_consulted']);

        return redirect()->route('cnpj.consultation', $business)
            ->with('status', __('Histórico de consultas limpo.'));
    }
}
