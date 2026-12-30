<?php

namespace App\Services;

final class SimplePdf
{
    /**
     * Gera um PDF 1.4 válido em memória (Helvetica / WinAnsiEncoding),
     * sem dependências externas, para relatórios limpos de uma página.
     *
     * @param  list<string>  $lines
     */
    public function render(string $title, array $lines, ?string $footer = null): string
    {
        $footer ??= __('Dia 20 — confira sempre os valores no portal oficial.');
        $commands = [];
        $commands[] = 'BT /F1 16 Tf 54 764 Td ('.$this->encodeText($title).') Tj ET';
        $commands[] = '0.88 0.87 0.84 RG 0.8 w 54 752 m 558 752 l S';

        $y = 728;
        foreach ($lines as $line) {
            if ($y < 70) {
                break;
            }
            if ($line === '') {
                $y -= 10;

                continue;
            }

            if (str_starts_with($line, '#')) {
                $heading = substr($line, 1);
                $commands[] = 'BT /F1 12 Tf 54 '.$y.' Td ('.$this->encodeText($heading).') Tj ET';
                $y -= 22;

                continue;
            }

            foreach ($this->wrap($line, 86) as $wrapped) {
                if ($y < 70) {
                    break;
                }
                $commands[] = 'BT /F1 10.5 Tf 54 '.$y.' Td ('.$this->encodeText($wrapped).') Tj ET';
                $y -= 16;
            }
        }

        $commands[] = '0.88 0.87 0.84 RG 0.6 w 54 54 m 558 54 l S';
        $commands[] = 'BT /F1 8.5 Tf 54 38 Td ('.$this->encodeText($footer).') Tj ET';

        $stream = implode("\n", $commands);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        for ($i = 1; $i <= 5; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= $i." 0 obj\n".$objects[$i]."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @return list<string>
     */
    private function wrap(string $line, int $maxLength): array
    {
        if (mb_strlen($line) <= $maxLength) {
            return [$line];
        }

        $words = preg_split('/\s+/', $line) ?: [$line];
        $result = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (mb_strlen($candidate) > $maxLength && $current !== '') {
                $result[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $result[] = $current;
        }

        return $result;
    }

    private function encodeText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
