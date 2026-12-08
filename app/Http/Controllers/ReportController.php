<?php
namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /* Period choices: key => [label, number of months shown]. */
    private const PERIODS = [
        '1m'  => ['This month', 1],
        '3m'  => ['Last 3 months', 3],
        '6m'  => ['Last 6 months', 6],
        '12m' => ['Last 12 months', 12],
    ];

    /* Office hours (08:30-17:00) split into time slots: label => [from, to). */
    private const TIME_SLOTS = [
        '8:30 – 10:00 AM'     => ['00:00', '10:00'],
        '10:00 AM – 12:00 PM' => ['10:00', '12:00'],
        '12:00 – 2:00 PM'     => ['12:00', '14:00'],
        '2:00 – 4:00 PM'      => ['14:00', '16:00'],
        '4:00 – 5:00 PM'      => ['16:00', '24:00'],
    ];

    public function index(Request $request): View
    {
        $now = now('Asia/Kuala_Lumpur');
        $today = $now->copy()->startOfDay();

        [$period, $start, $end] = $this->resolvePeriod($request);
        $periods = array_map(fn ($p) => $p[0], self::PERIODS);
        $monthCount = self::PERIODS[$period][1];

        /* ---------- 1. Needs action (not affected by the period) ---------- */

        $pendingCount = Appointment::where('status', 'Pending')->count();

        // Oldest requests first: they have been waiting the longest
        $pending = Appointment::with('user')
            ->where('status', 'Pending')
            ->oldest()
            ->take(4)
            ->get()
            ->map(function (Appointment $appointment) use ($today) {
                $date = Carbon::parse($appointment->preferred_date, 'Asia/Kuala_Lumpur')->startOfDay();
                $daysUntil = (int) $today->diffInDays($date, false);

                $appointment->waiting_days = (int) $appointment->created_at->timezone('Asia/Kuala_Lumpur')->startOfDay()->diffInDays($today);
                // Flag requests whose session is close, so they are decided in time
                $appointment->soon_label = match (true) {
                    $daysUntil < 0  => 'Date passed',
                    $daysUntil === 0 => 'Today',
                    $daysUntil === 1 => 'Tomorrow',
                    $daysUntil <= 3 => "In {$daysUntil} days",
                    default         => null,
                };

                return $appointment;
            });

        $oldestWaiting = $pending->first()?->waiting_days;

        // Approved sessions in the next 7 days (today included)
        $upcomingQuery = Appointment::with('user')
            ->where('status', 'Approved')
            ->whereBetween('preferred_date', [$today->toDateString(), $today->copy()->addDays(6)->toDateString()]);
        $upcomingCount = (clone $upcomingQuery)->count();
        $upcoming = $upcomingQuery
            ->orderBy('preferred_date')
            ->orderBy('preferred_time')
            ->take(5)
            ->get();

        /* ---------- 2-4. Figures for the chosen period (by preferred date) ---------- */

        $appointments = Appointment::whereBetween('preferred_date', [$start->toDateString(), $end->toDateString()])
            ->get(['status', 'purpose', 'preferred_date', 'preferred_time']);

        $total = $appointments->count();

        // Requests per month
        $byMonth = [];
        for ($i = 0; $i < $monthCount; $i++) {
            $byMonth[$start->copy()->addMonths($i)->format('Y-m')] = 0;
        }
        foreach ($appointments as $appointment) {
            $month = substr((string) $appointment->preferred_date, 0, 7);
            if (array_key_exists($month, $byMonth)) {
                $byMonth[$month]++;
            }
        }
        $currentMonth = $now->format('Y-m');

        // Requests by status
        $byStatus = collect(['Approved', 'Rejected', 'Pending'])
            ->mapWithKeys(fn ($status) => [$status => $appointments->where('status', $status)->count()]);

        // Requests by purpose (a student's own purpose text is grouped as Others)
        $byPurpose = array_fill_keys(array_merge(Appointment::PURPOSES, ['Others']), 0);
        foreach ($appointments as $appointment) {
            $byPurpose[$appointment->purpose_label]++;
        }
        arsort($byPurpose);

        // Latest rejections with the reason given (newest decision first)
        $recentRejections = Appointment::with('user')
            ->where('status', 'Rejected')
            ->latest('updated_at')
            ->take(3)
            ->get();

        // Busiest weekdays (bookings are Monday to Friday only)
        $byWeekday = array_fill_keys(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], 0);
        foreach ($appointments as $appointment) {
            $day = Carbon::parse($appointment->preferred_date)->format('D');
            if (array_key_exists($day, $byWeekday)) {
                $byWeekday[$day]++;
            }
        }

        // Busiest time slots
        $byTimeSlot = array_fill_keys(array_keys(self::TIME_SLOTS), 0);
        foreach ($appointments as $appointment) {
            $time = substr((string) $appointment->preferred_time, 0, 5);
            foreach (self::TIME_SLOTS as $label => [$from, $to]) {
                if ($time >= $from && $time < $to) {
                    $byTimeSlot[$label]++;
                    break;
                }
            }
        }

        return view('admin.reports.index', compact(
            'period',
            'periods',
            'pendingCount',
            'pending',
            'oldestWaiting',
            'upcoming',
            'upcomingCount',
            'total',
            'byMonth',
            'currentMonth',
            'byStatus',
            'byPurpose',
            'recentRejections',
            'byWeekday',
            'byTimeSlot'
        ));
    }

    /* The chosen period (default: last 6 months) as [key, first day, last day]. */
    private function resolvePeriod(Request $request): array
    {
        $period = $request->query('period');
        $period = is_string($period) && array_key_exists($period, self::PERIODS) ? $period : '6m';

        $now = now('Asia/Kuala_Lumpur');
        $start = $now->copy()->startOfMonth()->subMonths(self::PERIODS[$period][1] - 1);
        $end = $now->copy()->endOfMonth();

        return [$period, $start, $end];
    }
}
