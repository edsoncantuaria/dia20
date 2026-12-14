<?php

namespace App\Services;

use App\Rules\Cnpj;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Consulta de CNPJ na BrasilAPI (dados públicos da Receita Federal), com cache de 24h.
 * Retorna null quando o CNPJ não existe; lança CnpjLookupUnavailable quando o serviço falha.
 *
 * Só devolve campos que a fonte pública realmente entrega: razão social, nome
 * fantasia, situação cadastral, CNAE principal e secundários, abertura,
 * natureza jurídica, porte, opção pelo MEI/Simples e endereço resumido.
 * Sem CPF, sem score de crédito, sem quadro societário. Limites em LEGAL.md.
 */
class CnpjLookup
{
    private const TTL_SECONDS = 86400;

    /**
     * @return array{cnpj: string, razao_social: string, nome_fantasia: string,
     *     situacao: string, municipio: string, uf: string, logradouro: string,
     *     cnae_codigo: string, cnae_descricao: string,
     *     cnaes_secundarios: list<array{codigo: string, descricao: string}>,
     *     abertura: string, natureza_juridica: string, porte: string,
     *     mei: bool|null, simples: bool|null}|null
     */
    public function find(string $cnpj): ?array
    {
        $digits = Cnpj::normalize($cnpj);
        $key = "cnpj:v2:{$digits}";

        if (Cache::has($key)) {
            /** @var array<string, mixed>|false $cached */
            $cached = Cache::get($key);

            /** @var array{cnpj: string, razao_social: string, nome_fantasia: string, situacao: string, municipio: string, uf: string, logradouro: string, cnae_codigo: string, cnae_descricao: string, cnaes_secundarios: list<array{codigo: string, descricao: string}>, abertura: string, natureza_juridica: string, porte: string, mei: bool|null, simples: bool|null}|null */
            return $cached ?: null;
        }

        try {
            $response = Http::timeout(6)->acceptJson()->get(config('dia20.cnpj_api_url')."/{$digits}");
        } catch (ConnectionException) {
            throw new CnpjLookupUnavailable;
        }

        if ($response->status() === 404) {
            Cache::put($key, false, self::TTL_SECONDS);

            return null;
        }

        if (! $response->successful()) {
            throw new CnpjLookupUnavailable;
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new CnpjLookupUnavailable;
        }

        $secundarios = [];
        foreach ((array) ($data['cnaes_secundarios'] ?? []) as $cnae) {
            if (is_array($cnae) && isset($cnae['codigo'])) {
                $secundarios[] = [
                    'codigo' => (string) $cnae['codigo'],
                    'descricao' => (string) ($cnae['descricao'] ?? ''),
                ];
            }
        }

        $result = [
            'cnpj' => Cnpj::format($digits),
            'razao_social' => (string) ($data['razao_social'] ?? ''),
            'nome_fantasia' => (string) ($data['nome_fantasia'] ?? ''),
            'situacao' => (string) ($data['descricao_situacao_cadastral'] ?? ''),
            'municipio' => (string) ($data['municipio'] ?? ''),
            'uf' => (string) ($data['uf'] ?? ''),
            'logradouro' => trim(($data['descricao_tipo_de_logradouro'] ?? '').' '.($data['logradouro'] ?? '')),
            'cnae_codigo' => isset($data['cnae_fiscal']) ? (string) $data['cnae_fiscal'] : '',
            'cnae_descricao' => (string) ($data['cnae_fiscal_descricao'] ?? ''),
            'cnaes_secundarios' => $secundarios,
            'abertura' => (string) ($data['data_inicio_atividade'] ?? ''),
            'natureza_juridica' => (string) ($data['natureza_juridica'] ?? ''),
            'porte' => (string) ($data['porte'] ?? ''),
            'mei' => isset($data['opcao_pelo_mei']) ? (bool) $data['opcao_pelo_mei'] : null,
            'simples' => isset($data['opcao_pelo_simples']) ? (bool) $data['opcao_pelo_simples'] : null,
        ];

        Cache::put($key, $result, self::TTL_SECONDS);

        return $result;
    }
}
