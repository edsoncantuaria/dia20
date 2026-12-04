<?php

namespace Tests\Unit\Rules;

use App\Rules\Cnpj;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CnpjTest extends TestCase
{
    public static function validCnpjs(): array
    {
        return [
            ['11.222.333/0001-81'],
            ['11222333000181'],
            ['45.723.174/0001-10'],
            ['45723174000110'],
        ];
    }

    public static function invalidCnpjs(): array
    {
        return [
            ['00.000.000/0000-00'],
            ['11.111.111/1111-11'],
            ['22.222.222/2222-22'],
            ['11222333000182'],
            ['11222333000171'],
            ['123'],
            [''],
            ['abcdefghijklmno'],
            ['11.222.333/0001-8'],
        ];
    }

    #[DataProvider('validCnpjs')]
    public function test_accepts_valid_cnpj(string $cnpj): void
    {
        $this->assertTrue(Cnpj::isValid($cnpj));
    }

    #[DataProvider('invalidCnpjs')]
    public function test_rejects_invalid_cnpj(string $cnpj): void
    {
        $this->assertFalse(Cnpj::isValid($cnpj));
    }

    public function test_rejects_repeated_digit_sequences(): void
    {
        foreach (range(0, 9) as $d) {
            $this->assertFalse(Cnpj::isValid(str_repeat((string) $d, 14)));
        }
    }

    public function test_normalize_removes_formatting(): void
    {
        $this->assertSame('11222333000181', Cnpj::normalize('11.222.333/0001-81'));
    }

    public function test_format_masks_cnpj(): void
    {
        $this->assertSame('11.222.333/0001-81', Cnpj::format('11222333000181'));
    }

    public function test_validation_rule_fails_for_invalid_cnpj(): void
    {
        $validator = Validator::make(
            ['cnpj' => '11.111.111/1111-11'],
            ['cnpj' => [new Cnpj]]
        );

        $this->assertTrue($validator->fails());
    }

    public function test_validation_rule_passes_for_valid_cnpj(): void
    {
        $validator = Validator::make(
            ['cnpj' => '11.222.333/0001-81'],
            ['cnpj' => [new Cnpj]]
        );

        $this->assertFalse($validator->fails());
    }
}
