<?php

namespace App\Console\Commands;

use App\Mail\DailyActivityMail;
use App\Models\Alert;
use App\Models\User;
use App\Support\ActivityFeed;
use App\Support\ActivityStats;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/** Admin tracking — the 8:30 pm IST summary. Off when the setting daily_summary_enabled is 0. */
class DailyActivitySummary extends Command
{
    protected $signature = 'dhyaan:daily-summary {--day= : YYYY-MM-DD, default today}';

    protected $description = 'Email Admin the day: one line per person, plus alerts';

    public function handle(): int
    {
        if ((string) setting('daily_summary_enabled', '1') !== '1') {
            $this->info('Daily summary is switched off in Settings.');

            return self::SUCCESS;
        }

        $tz = config('app.timezone');
        $from = ($this->option('day') ? Carbon::parse($this->option('day'), $tz) : now($tz))->startOfDay();
        $until = $from->copy()->addDay();

        $people = [];
        foreach (User::orderBy('name')->get() as $u) {
            $secs = ActivityStats::activeSeconds($u->id, $from, $until);
            $c = ActivityStats::counts($u->id, $from, $until);
            if ($secs === 0 && array_sum($c) === 0) {
                continue;
            }
            $people[] = [
                'who' => ActivityFeed::short($u->name), 'role' => $u->roleLabel(),
                'active' => intdiv($secs, 3600).'h '.str_pad((string) intdiv($secs % 3600, 60), 2, '0', STR_PAD_LEFT).'m',
                'views' => $c['views'], 'reveals' => $c['reveals'], 'cards' => $c['cards_opened'],
                'calls' => $c['calls_logged'], 'handovers' => $c['handovers'], 'visits' => $c['visits_booked'],
                'deletions' => $c['deletions'],
            ];
        }

        $alerts = Alert::with('user')->where('created_at', '>=', $from)->where('created_at', '<', $until)->orderBy('id')->get()
            ->map(fn (Alert $a) => $a->created_at->timezone($tz)->format('H:i').' '.$a->label().($a->user ? ' — '.ActivityFeed::short($a->user->name) : ''))
            ->all();

        $recipients = SendActivityAlerts::recipients();
        foreach ($recipients as $person) {
            Mail::to($person->email)->send(new DailyActivityMail($from, $people, $alerts));
        }
        $this->info('Sent to '.$recipients->count().' recipient(s): '.count($people).' people, '.count($alerts).' alerts.');

        return self::SUCCESS;
    }
}
