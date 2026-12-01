<?php

declare(strict_types=1);

use App\Modules\Ledger\Models\Frequency;
use App\Modules\Ledger\Support\BookDay;
use App\Modules\Ledger\Support\BudgetMonth;
use App\Modules\Ledger\Support\Schedule;

/**
 * @return list<string>
 */
function datesInMonth(Schedule $schedule, string $month): array
{
    return $schedule->datesIn(BudgetMonth::parse($month));
}

it('REQ-2.2 lists five weekly due dates in a month that has five of the weekday', function (): void {
    expect(datesInMonth(new Schedule(Frequency::Weekly, 1, '2026-11-02', null), '2026-11'))
        ->toBe(['2026-11-02', '2026-11-09', '2026-11-16', '2026-11-23', '2026-11-30']);
});

it('REQ-2.2 lists four weekly due dates in a month that has four of the weekday', function (): void {
    expect(datesInMonth(new Schedule(Frequency::Weekly, 1, '2026-11-05', null), '2026-11'))
        ->toBe(['2026-11-05', '2026-11-12', '2026-11-19', '2026-11-26']);
});

it('REQ-2.2 lists a monthly rule every 2 months only in the months of its cycle', function (): void {
    $schedule = new Schedule(Frequency::Monthly, 2, '2026-01-15', null);

    expect(datesInMonth($schedule, '2026-11'))->toBe(['2026-11-15'])
        ->and(datesInMonth($schedule, '2026-12'))->toBe([]);
});

it('REQ-2.2 lists a yearly rule only in the month of its start', function (): void {
    $schedule = new Schedule(Frequency::Yearly, 1, '2026-03-15', null);

    expect(datesInMonth($schedule, '2026-03'))->toBe(['2026-03-15'])
        ->and(datesInMonth($schedule, '2027-03'))->toBe(['2027-03-15'])
        ->and(datesInMonth($schedule, '2026-11'))->toBe([]);
});

it('REQ-2.2 drops the dates after ends_on in the middle of the month', function (): void {
    expect(datesInMonth(new Schedule(Frequency::Weekly, 1, '2026-11-02', '2026-11-15'), '2026-11'))
        ->toBe(['2026-11-02', '2026-11-09']);
});

it('REQ-2.2 lists nothing in the months before starts_on', function (): void {
    $schedule = new Schedule(Frequency::Monthly, 1, '2026-12-01', null);

    expect(datesInMonth($schedule, '2026-11'))->toBe([])
        ->and(datesInMonth($schedule, '2026-12'))->toBe(['2026-12-01']);
});

it('REQ-2.2 never overflows a day 31 start into the next month', function (): void {
    $schedule = new Schedule(Frequency::Monthly, 1, '2026-01-31', null);

    expect(datesInMonth($schedule, '2026-02'))->toBe(['2026-02-28'])
        ->and(datesInMonth($schedule, '2026-04'))->toBe(['2026-04-30'])
        ->and(datesInMonth($schedule, '2026-06'))->toBe(['2026-06-30'])
        ->and(datesInMonth($schedule, '2026-03'))->toBe(['2026-03-31']);
});

it('REQ-2.1 gives the same dates as dueDate filtered by the month, for 200 generated schedules', function (): void {
    mt_srand(2026);

    for ($case = 0; $case < 200; $case++) {
        $frequency = Frequency::cases()[mt_rand(0, 2)];
        $interval = mt_rand(1, 12);
        $startsOn = BookDay::addDays('2024-01-01', mt_rand(0, 900));
        $endsOn = mt_rand(0, 1) === 1 ? BookDay::addDays($startsOn, mt_rand(0, 1200)) : null;
        $schedule = new Schedule($frequency, $interval, $startsOn, $endsOn);
        $month = BudgetMonth::parse(substr(BookDay::addDays('2024-01-01', mt_rand(0, 1800)), 0, 7));

        $expected = [];

        for ($index = 0; ; $index++) {
            $due = $schedule->dueDate($index);

            if ($due === null || $due > $month->last) {
                break;
            }

            if ($due >= $month->first) {
                $expected[] = $due;
            }
        }

        expect($schedule->datesIn($month))->toBe($expected, "case {$case}: {$frequency->value} every {$interval} from {$startsOn}");
    }
});
