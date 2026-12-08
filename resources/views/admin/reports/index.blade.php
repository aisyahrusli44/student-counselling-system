@extends('layouts.portal')

@section('title', 'Reports | UniCare')

@section('page-title', 'Reports')
@section('page-subtitle', 'An overview of counselling requests across the system.')

@section('page-actions')
    <form method="GET" action="{{ route('admin.reports.index') }}" class="period-form">
        <label for="period" class="period-label">Period</label>
        <select id="period" name="period" class="period-select" onchange="this.form.submit()">
            @foreach ($periods as $key => $label)
                <option value="{{ $key }}" @selected($key === $period)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-outline btn-sm">Apply</button></noscript>
    </form>
    <button type="button" class="btn btn-outline btn-sm" onclick="window.print()" title="Print or save as PDF">
        <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Print
    </button>
@endsection

@php
    $monthMax = max(1, max($byMonth));
    $statusMax = max(1, max($byStatus->all()));
    $purposeMax = max(1, max($byPurpose));
    $weekdayMax = max(1, max($byWeekday));
    $slotMax = max(1, max($byTimeSlot));
    $statusClass = ['Pending' => 'pending', 'Approved' => 'approved', 'Rejected' => 'rejected'];
    $periodLabel = $periods[$period];
    $dayWord = fn (int $n) => $n === 0 ? 'Today' : $n . ' ' . \Illuminate\Support\Str::plural('day', $n);
@endphp

@section('portal-content')
<div class="report">

    {{-- Only shown on the printout / PDF --}}
    <div class="print-only print-head">
        <span>Period: {{ $periodLabel }}</span>
        <span>Printed on {{ now('Asia/Kuala_Lumpur')->format('d M Y, g:i A') }}</span>
    </div>

    <div class="stats">
        <div class="stat {{ $pendingCount > 0 ? 'stat-alert' : '' }}">
            <div class="stat-icon pending"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
            <div><div class="stat-value">{{ $pendingCount }}</div><div class="stat-label">Pending now</div></div>
        </div>
        <div class="stat">
            <div class="stat-icon info"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></div>
            <div><div class="stat-value">{{ $total }}</div><div class="stat-label">Total requests</div></div>
        </div>
    </div>

    {{-- 1. Needs action --}}
    <h2 class="report-section"><span>1 · Needs action</span> — check these first</h2>
    <div class="report-grid">
        <section class="card" aria-labelledby="pending-heading">
            <div class="card-header report-head">
                <h3 id="pending-heading">Pending</h3>
                @if ($oldestWaiting !== null)
                    <span class="field-hint">Oldest request waiting {{ strtolower($dayWord($oldestWaiting)) }}</span>
                @endif
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Student</th><th>Requested for</th><th>Waiting</th><th><span class="sr-only">Action</span></th></tr></thead>
                    <tbody>
                        @forelse ($pending as $appointment)
                            <tr>
                                <td>{{ $appointment->user->name }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($appointment->preferred_date)->format('D j M') }},
                                    {{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}
                                    @if ($appointment->soon_label)
                                        <span class="chip-soon">{{ $appointment->soon_label }}</span>
                                    @endif
                                </td>
                                <td>{{ $dayWord($appointment->waiting_days) }}</td>
                                <td class="text-right"><a href="{{ route('admin.appointments.index') }}#appointment-{{ $appointment->id }}">Review</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">No pending requests. All caught up.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($pendingCount > $pending->count())
                <div class="report-foot"><a href="{{ route('admin.appointments.index') }}">View all {{ $pendingCount }} pending requests</a></div>
            @endif
        </section>

        <section class="card" aria-labelledby="upcoming-heading">
            <div class="card-header report-head">
                <h3 id="upcoming-heading">Upcoming sessions</h3>
                <span class="field-hint">Approved, next 7 days</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Date &amp; time</th><th>Student</th><th>Purpose</th></tr></thead>
                    <tbody>
                        @forelse ($upcoming as $appointment)
                            <tr>
                                <td>
                                    {{ \Carbon\Carbon::parse($appointment->preferred_date)->format('D j M') }},
                                    {{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}
                                </td>
                                <td>{{ $appointment->user->name }}</td>
                                <td>{{ $appointment->purpose_label }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="table-empty">No approved sessions in the next 7 days.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($upcomingCount > $upcoming->count())
                <div class="report-foot">+ {{ $upcomingCount - $upcoming->count() }} more this week</div>
            @endif
        </section>
    </div>

    {{-- 2. Overview --}}
    <h2 class="report-section"><span>2 · Overview</span> — how requests are going ({{ strtolower($periodLabel) }})</h2>
    <div class="split">
        <section class="card main-col" aria-labelledby="month-heading">
            <div class="card-header report-head">
                <h3 id="month-heading">Requests per month</h3>
                <span class="field-hint">By preferred date</span>
            </div>
            <div class="card-body">
                <div class="col-chart" style="grid-template-columns: repeat({{ count($byMonth) }}, minmax(0, 1fr))" role="img"
                     aria-label="Requests per month: {{ collect($byMonth)->map(fn ($n, $m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M') . ' ' . $n)->implode(', ') }}">
                    @foreach ($byMonth as $month => $count)
                        <div class="col">
                            <span class="col-value">{{ $count }}</span>
                            <span class="col-bar {{ $month === $currentMonth ? 'is-current' : '' }}" style="height: {{ round($count / $monthMax * 100) }}%"></span>
                            <span class="col-label">{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card side-col" aria-labelledby="status-heading">
            <div class="card-header report-head"><h3 id="status-heading">By status</h3></div>
            <div class="card-body bar-list">
                @foreach ($byStatus as $status => $count)
                    <div class="bar-row">
                        <div class="bar-head"><span>{{ $status }}</span><strong>{{ $count }}</strong></div>
                        <div class="bar-track"><span class="bar-fill {{ $statusClass[$status] }}" style="width: {{ round($count / $statusMax * 100) }}%"></span></div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- 3. Review --}}
    <h2 class="report-section"><span>3 · Review</span> — what students ask for and why requests are rejected</h2>
    <div class="report-grid">
        <section class="card" aria-labelledby="purpose-heading">
            <div class="card-header report-head">
                <h3 id="purpose-heading">By purpose</h3>
                <span class="field-hint">What students want to talk about</span>
            </div>
            <div class="card-body bar-list">
                @foreach ($byPurpose as $purpose => $count)
                    <div class="bar-row">
                        <div class="bar-head">
                            <span>{{ $purpose }}</span>
                            <strong>{{ $count }} <span class="field-hint">({{ $total > 0 ? round($count / $total * 100) : 0 }}%)</span></strong>
                        </div>
                        <div class="bar-track"><span class="bar-fill" style="width: {{ round($count / $purposeMax * 100) }}%"></span></div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card" aria-labelledby="rejections-heading">
            <div class="card-header report-head">
                <h3 id="rejections-heading">Recent rejections</h3>
                <span class="field-hint">Last 3, with reason</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Date</th><th>Student</th><th>Reason</th></tr></thead>
                    <tbody>
                        @forelse ($recentRejections as $appointment)
                            <tr>
                                <td>{{ $appointment->updated_at->timezone('Asia/Kuala_Lumpur')->format('j M') }}</td>
                                <td>{{ $appointment->user->name }}</td>
                                <td class="cell-wrap">{{ $appointment->rejection_reason ?: 'No reason given' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="table-empty">No rejected requests yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- 4. Planning --}}
    <h2 class="report-section"><span>4 · Planning</span> — when students want sessions</h2>
    <div class="report-grid">
        <section class="card" aria-labelledby="days-heading">
            <div class="card-header report-head">
                <h3 id="days-heading">Busiest days</h3>
                <span class="field-hint">Requests by weekday</span>
            </div>
            <div class="card-body hbar-list">
                @foreach ($byWeekday as $day => $count)
                    <div class="hbar-row">
                        <span class="hbar-label">{{ $day }}</span>
                        <div class="bar-track"><span class="bar-fill {{ $count > 0 && $count === $weekdayMax ? 'is-top' : '' }}" style="width: {{ round($count / $weekdayMax * 100) }}%"></span></div>
                        <strong class="hbar-value">{{ $count }}</strong>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card" aria-labelledby="slots-heading">
            <div class="card-header report-head">
                <h3 id="slots-heading">Busiest time slots</h3>
                <span class="field-hint">Office hours 8:30 AM – 5:00 PM</span>
            </div>
            <div class="card-body hbar-list">
                @foreach ($byTimeSlot as $slot => $count)
                    <div class="hbar-row hbar-wide">
                        <span class="hbar-label">{{ $slot }}</span>
                        <div class="bar-track"><span class="bar-fill {{ $count > 0 && $count === $slotMax ? 'is-top' : '' }}" style="width: {{ round($count / $slotMax * 100) }}%"></span></div>
                        <strong class="hbar-value">{{ $count }}</strong>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

</div>
@endsection
