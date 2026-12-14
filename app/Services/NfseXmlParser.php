<?php

namespace App\Services;

use DOMDocument;
use DOMElement;

/**
 * Parser de XML de NFS-e já emitida. Dois layouts documentados:
 *
 * - "nacional": NFS-e do Emissor Nacional (infNFSe + DPS/infDPS).
 * - "abrasf": layout municipal ABRASF (CompNfse/Nfse/InfNfse).
 *
 * Não emite nota, não chama prefeitura nem o portal nacional: só lê o
 * arquivo enviado. Layout fora desses dois cai em "revisar" na tela.
 */
class NfseXmlParser
{
    public const MAX_BYTES = 2_097_152;

    /**
     * @return array{layout: string, number: ?string, verification_code: ?string,
     *     competence_on: ?string, issued_on: ?string, provider_document: ?string,
     *     provider_name: ?string, taker_document: ?string, taker_name: ?string,
     *     service_code: ?string, service_description: ?string, amount_cents: ?int,
     *     iss_cents: ?int, net_cents: ?int, municipality: ?string}
     */
    public function parse(string $xml): array
    {
        if (trim($xml) === '') {
            throw new NfseParseException('O arquivo está vazio.');
        }

        if (strlen($xml) > self::MAX_BYTES) {
            throw new NfseParseException('O XML passa de 2 MB e não foi lido.');
        }

        if (preg_match('/<!DOCTYPE[^>]*(\[|ENTITY)/i', $xml) === 1) {
            throw new NfseParseException('O XML declara entidades externas e foi recusado por segurança.');
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || $document->documentElement === null) {
            throw new NfseParseException('O arquivo não é um XML válido.');
        }

        $root = $document->documentElement;

        $parsed = $this->find($root, 'infNFSe') !== null
            ? $this->parseNacional($root)
            : $this->parseAbrasf($root);

        if ($parsed['number'] === null && $parsed['amount_cents'] === null) {
            throw new NfseParseException('Não foram encontrados número nem valor de NFS-e neste XML (layout não reconhecido).');
        }

        return $parsed;
    }

    /**
     * @return array{layout: string, number: ?string, verification_code: ?string,
     *     competence_on: ?string, issued_on: ?string, provider_document: ?string,
     *     provider_name: ?string, taker_document: ?string, taker_name: ?string,
     *     service_code: ?string, service_description: ?string, amount_cents: ?int,
     *     iss_cents: ?int, net_cents: ?int, municipality: ?string}
     */
    private function parseNacional(DOMElement $root): array
    {
        $inf = $this->find($root, 'infNFSe') ?? $root;
        $dps = $this->find($root, 'infDPS') ?? $root;
        $prest = $this->find($dps, 'prest');
        $toma = $this->find($dps, 'toma');
        $serv = $this->find($dps, 'serv');
        $valores = $this->find($inf, 'valores') ?? $this->find($dps, 'valores');

        $amount = $this->money($this->text($valores, 'vServ') ?? $this->text($dps, 'vServ'));
        $iss = $this->money($this->text($valores, 'vISSQN') ?? $this->text($inf, 'vISSQN'));
        $net = $this->money($this->text($valores, 'vLiq'));

        return [
            'layout' => 'nacional',
            'number' => $this->text($inf, 'nNFSe'),
            'verification_code' => $this->attribute($inf, 'Id') ?? $this->text($inf, 'cVerif'),
            'competence_on' => $this->date($this->text($dps, 'dCompet') ?? $this->text($inf, 'dCompet')),
            'issued_on' => $this->date($this->text($inf, 'dhProc') ?? $this->text($dps, 'dhEmi')),
            'provider_document' => $this->document($prest),
            'provider_name' => $this->text($prest, 'xNome'),
            'taker_document' => $this->document($toma),
            'taker_name' => $this->text($toma, 'xNome'),
            'service_code' => $this->text($serv, 'cTribNac') ?? $this->text($serv, 'cServ'),
            'service_description' => $this->text($serv, 'xDescServ'),
            'amount_cents' => $amount,
            'iss_cents' => $iss,
            'net_cents' => $net ?? ($amount !== null && $iss !== null ? $amount - $iss : null),
            'municipality' => $this->text($inf, 'xLocEmi') ?? $this->text($inf, 'xLocPrestacao'),
        ];
    }

    /**
     * @return array{layout: string, number: ?string, verification_code: ?string,
     *     competence_on: ?string, issued_on: ?string, provider_document: ?string,
     *     provider_name: ?string, taker_document: ?string, taker_name: ?string,
     *     service_code: ?string, service_description: ?string, amount_cents: ?int,
     *     iss_cents: ?int, net_cents: ?int, municipality: ?string}
     */
    private function parseAbrasf(DOMElement $root): array
    {
        $inf = $this->find($root, 'InfNfse') ?? $root;
        $servico = $this->find($inf, 'Servico');
        $valores = $this->find($servico, 'Valores') ?? $this->find($inf, 'Valores');
        $prestador = $this->find($inf, 'PrestadorServico') ?? $this->find($inf, 'Prestador');
        $tomador = $this->find($inf, 'TomadorServico') ?? $this->find($inf, 'Tomador');

        $amount = $this->money($this->text($valores, 'ValorServicos'));
        $iss = $this->money($this->text($valores, 'ValorIss'));
        $net = $this->money($this->text($valores, 'ValorLiquidoNfse'));

        return [
            'layout' => 'abrasf',
            'number' => $this->text($inf, 'Numero'),
            'verification_code' => $this->text($inf, 'CodigoVerificacao'),
            'competence_on' => $this->date($this->text($inf, 'Competencia')),
            'issued_on' => $this->date($this->text($inf, 'DataEmissao')),
            'provider_document' => $this->document($prestador),
            'provider_name' => $this->text($prestador, 'RazaoSocial') ?? $this->text($prestador, 'NomeFantasia'),
            'taker_document' => $this->document($tomador),
            'taker_name' => $this->text($tomador, 'RazaoSocial'),
            'service_code' => $this->text($servico, 'ItemListaServico') ?? $this->text($servico, 'CodigoCnae'),
            'service_description' => $this->text($servico, 'Discriminacao'),
            'amount_cents' => $amount,
            'iss_cents' => $iss,
            'net_cents' => $net ?? ($amount !== null && $iss !== null ? $amount - $iss : null),
            'municipality' => $this->text($servico, 'MunicipioPrestacaoServico') ?? $this->text($inf, 'MunicipioPrestacaoServico'),
        ];
    }

    private function find(?DOMElement $scope, string $localName): ?DOMElement
    {
        if ($scope === null) {
            return null;
        }

        if ($scope->localName === $localName) {
            return $scope;
        }

        foreach ($scope->getElementsByTagName('*') as $element) {
            if ($element->localName === $localName) {
                return $element;
            }
        }

        return null;
    }

    private function text(?DOMElement $scope, string $localName): ?string
    {
        $element = $this->find($scope, $localName);
        if ($element === null) {
            return null;
        }

        $value = trim($element->textContent);

        return $value === '' ? null : $value;
    }

    private function attribute(DOMElement $element, string $name): ?string
    {
        $value = trim($element->getAttribute($name));

        return $value === '' ? null : $value;
    }

    /** CNPJ ou CPF dentro de um bloco de parte (prestador/tomador), em qualquer layout. */
    private function document(?DOMElement $party): ?string
    {
        foreach (['CNPJ', 'Cnpj', 'CPF', 'Cpf'] as $tag) {
            $value = $this->text($party, $tag);
            if ($value !== null) {
                $digits = preg_replace('/\D/', '', $value) ?? '';

                return $digits !== '' ? $digits : $value;
            }
        }

        return null;
    }

    private function date(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $value, $m) === 1) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $value, $m) === 1) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', trim($value), $m) === 1) {
            return "{$m[1]}-{$m[2]}-01";
        }

        return null;
    }

    /** Valor decimal do XML ("1500.00" ou "1.500,00") para centavos, sem float. */
    private function money(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $raw = trim(str_replace(['R$', ' '], '', $value));
        if ($raw === '' || preg_match('/^-?[\d.,]+$/', $raw) !== 1) {
            return null;
        }

        if (str_contains($raw, ',')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        }

        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '-');
        [$reais, $centavos] = array_pad(explode('.', $raw, 2), 2, '0');
        $centavos = str_pad(substr($centavos, 0, 2), 2, '0');
        $cents = ((int) $reais) * 100 + (int) $centavos;

        return $negative ? -$cents : $cents;
    }
}
