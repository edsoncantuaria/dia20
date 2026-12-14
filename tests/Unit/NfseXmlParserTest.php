<?php

namespace Tests\Unit;

use App\Services\NfseParseException;
use App\Services\NfseXmlParser;
use PHPUnit\Framework\TestCase;

class NfseXmlParserTest extends TestCase
{
    private NfseXmlParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new NfseXmlParser;
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/../../fixtures/nfse/'.$name);
    }

    public function test_parses_nacional_layout(): void
    {
        $parsed = $this->parser->parse($this->fixture('nacional-valida.xml'));

        $this->assertSame('nacional', $parsed['layout']);
        $this->assertSame('42', $parsed['number']);
        $this->assertSame('2026-06-01', $parsed['competence_on']);
        $this->assertSame('2026-06-10', $parsed['issued_on']);
        $this->assertSame('11222333000181', $parsed['taker_document']);
        $this->assertSame('Padaria do Cedro LTDA', $parsed['taker_name']);
        $this->assertSame('12345678000195', $parsed['provider_document']);
        $this->assertSame('1401', $parsed['service_code']);
        $this->assertSame('Confecção de uniformes sob medida', $parsed['service_description']);
        $this->assertSame(150000, $parsed['amount_cents']);
        $this->assertSame(3000, $parsed['iss_cents']);
        $this->assertSame(147000, $parsed['net_cents']);
        $this->assertSame('Niterói', $parsed['municipality']);
    }

    public function test_parses_abrasf_layout_with_company_taker(): void
    {
        $parsed = $this->parser->parse($this->fixture('abrasf-valida.xml'));

        $this->assertSame('abrasf', $parsed['layout']);
        $this->assertSame('107', $parsed['number']);
        $this->assertSame('AB12-CD34', $parsed['verification_code']);
        $this->assertSame('2026-06-01', $parsed['competence_on']);
        $this->assertSame('99888777000100', $parsed['taker_document']);
        $this->assertSame('Clínica Exemplo Saúde LTDA', $parsed['taker_name']);
        $this->assertSame('01.07', $parsed['service_code']);
        $this->assertSame(280000, $parsed['amount_cents']);
        $this->assertSame(5600, $parsed['iss_cents']);
        $this->assertSame(274400, $parsed['net_cents']);
    }

    public function test_parses_abrasf_layout_with_person_taker(): void
    {
        $parsed = $this->parser->parse($this->fixture('abrasf-tomador-pf.xml'));

        $this->assertSame('108', $parsed['number']);
        $this->assertSame('52998224725', $parsed['taker_document']);
        $this->assertSame('Maria Exemplo da Silva', $parsed['taker_name']);
        $this->assertSame(45000, $parsed['amount_cents']);
        $this->assertSame(900, $parsed['iss_cents']);
    }

    public function test_broken_xml_throws_for_review_state(): void
    {
        $this->expectException(NfseParseException::class);
        $this->expectExceptionMessage('não é um XML válido');

        $this->parser->parse($this->fixture('invalida.xml'));
    }

    public function test_unknown_layout_throws_for_review_state(): void
    {
        $this->expectException(NfseParseException::class);
        $this->expectExceptionMessage('layout não reconhecido');

        $this->parser->parse('<?xml version="1.0"?><Pedido><Item>1</Item></Pedido>');
    }

    public function test_rejects_doctype_entities(): void
    {
        $this->expectException(NfseParseException::class);
        $this->expectExceptionMessage('entidades externas');

        $this->parser->parse('<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e "boom">]><x>&e;</x>');
    }

    public function test_money_accepts_brazilian_format(): void
    {
        $xml = str_replace('2800.00', '2.800,00', $this->fixture('abrasf-valida.xml'));

        $this->assertSame(280000, $this->parser->parse($xml)['amount_cents']);
    }
}
