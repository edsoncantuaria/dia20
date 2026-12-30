<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Payment;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function ics(Business $business, int $year): Response
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $obligations = $business->obligationsForYear($year);
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Dia 20//Dia 20//PT-BR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Dia 20 - '.$this->escapeIcs($business->name).' '.$year,
        ];

        $now = now('UTC')->format('Ymd\THis\Z');

        foreach ($obligations as $obligation) {
            $date = $obligation->nominalDueDate->format('Ymd');
            $dateEnd = $obligation->nominalDueDate->modify('+1 day')->format('Ymd');
            $uid = sprintf(
                'dia20-%d-%s-%s@dia20',
                $business->id,
                $obligation->kind->value,
                $obligation->competence
            );
            $summary = $obligation->kind->label().' ('.__('competência :competence', ['competence' => $obligation->competence]).')';
            $description = __('Vencimento nominal: :date.', ['date' => $obligation->nominalDueDate->format('d/m/Y')]);
            if ($obligation->fallsOnNonBusinessDay) {
                $description .= ' '.__('Cai em dia sem expediente. Dia útil seguinte: :date.', ['date' => $obligation->nextBusinessDay->format('d/m/Y')]);
                $description .= ' '.__('Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.');
            }
            $description .= ' '.__('O Dia 20 não substitui o PGMEI nem um contador.');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$this->escapeIcs($uid);
            $lines[] = 'DTSTAMP:'.$now;
            $lines[] = 'DTSTART;VALUE=DATE:'.$date;
            $lines[] = 'DTEND;VALUE=DATE:'.$dateEnd;
            $lines[] = 'SUMMARY:'.$this->escapeIcs($summary);
            $lines[] = 'DESCRIPTION:'.$this->escapeIcs($description);
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        $body = implode("\r\n", $lines)."\r\n";

        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="dia20-'.$year.'.ics"',
        ]);
    }

    public function csv(Business $business, int $year): StreamedResponse
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $obligations = $business->obligationsForYear($year);
        $payments = $business->payments()->get()->keyBy(
            fn (Payment $p): string => $p->kind->value.'|'.$p->competence
        );

        $filename = 'dia20-'.$year.'.csv';

        return response()->streamDownload(function () use ($obligations, $payments): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Tipo'), __('Competência'), __('Vencimento nominal'), __('Cai em dia sem expediente'), __('Próximo dia útil'), __('Pago'), __('Data do pagamento'), __('Valor (centavos)'), __('Observação')], ';');

            foreach ($obligations as $obligation) {
                $payment = $payments->get($obligation->kind->value.'|'.$obligation->competence);
                fputcsv($out, [
                    $obligation->kind->label(),
                    $obligation->competence,
                    $obligation->nominalDueDate->format('d/m/Y'),
                    $obligation->fallsOnNonBusinessDay ? __('Sim') : __('Não'),
                    $obligation->nextBusinessDay->format('d/m/Y'),
                    $payment instanceof Payment ? __('Sim') : __('Não'),
                    $payment instanceof Payment ? ($payment->paid_on?->format('d/m/Y') ?? '') : '',
                    $payment instanceof Payment ? ($payment->amount_cents ?? '') : '',
                    $payment instanceof Payment ? ($payment->note ?? '') : '',
                ], ';');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function escapeIcs(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(["\r\n", "\n", "\r"], '\\n', $value);
        $value = str_replace([',', ';'], ['\\,', '\\;'], $value);

        return $value;
    }
}
