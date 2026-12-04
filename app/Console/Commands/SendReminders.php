<?php

namespace App\Console\Commands;

use App\Mail\ObligationReminderMail;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderLog;
use App\Models\ReminderPreference;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendReminders extends Command
{
    protected $signature = 'dia20:lembretes';

    protected $description = 'Envia lembretes de obrigações do MEI conforme as preferências';

    public function handle(): int
    {
        $today = CarbonImmutable::now('America/Sao_Paulo')->startOfDay();
        $sentCount = 0;

        $businesses = Business::query()
            ->with(['user', 'reminderPreference', 'payments'])
            ->whereHas('reminderPreference')
            ->get();

        foreach ($businesses as $business) {
            /** @var Business $business */
            $preferences = $business->reminderPreference;
            if (! $preferences instanceof ReminderPreference) {
                continue;
            }

            $offsets = [];
            if ($preferences->remind_7d) {
                $offsets[] = 7;
            }
            if ($preferences->remind_3d) {
                $offsets[] = 3;
            }
            if ($preferences->remind_on_day) {
                $offsets[] = 0;
            }

            if ($offsets === []) {
                continue;
            }

            $years = array_unique([(int) $today->format('Y'), (int) $today->format('Y') + 1, (int) $today->format('Y') - 1]);
            $items = [];
            $seen = [];

            foreach ($years as $year) {
                foreach ($business->obligationsForYear($year) as $obligation) {
                    $due = CarbonImmutable::instance($obligation->nominalDueDate)->startOfDay();
                    $days = (int) $today->diffInDays($due, false);

                    if (! in_array($days, $offsets, true)) {
                        continue;
                    }

                    $key = $obligation->kind->value.'|'.$obligation->competence.'|'.$days;
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    $isPaid = $business->payments->contains(
                        fn (Payment $p): bool => $p->kind === $obligation->kind
                            && $p->competence === $obligation->competence
                    );
                    if ($isPaid) {
                        continue;
                    }

                    $alreadySent = ReminderLog::query()
                        ->where('business_id', $business->id)
                        ->where('kind', $obligation->kind->value)
                        ->where('competence', $obligation->competence)
                        ->where('channel', 'email')
                        ->whereDate('sent_on', $today->toDateString())
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    $items[] = [
                        'obligation' => $obligation,
                        'days' => $days,
                    ];
                }
            }

            if ($items === []) {
                continue;
            }

            Mail::to($business->user->email)->send(new ObligationReminderMail($business, $items));

            foreach ($items as $item) {
                ReminderLog::query()->create([
                    'business_id' => $business->id,
                    'kind' => $item['obligation']->kind->value,
                    'competence' => $item['obligation']->competence,
                    'channel' => 'email',
                    'sent_on' => $today->toDateString(),
                ]);
            }

            $sentCount++;
        }

        $this->info("Lembretes enviados: {$sentCount}.");

        return self::SUCCESS;
    }
}
