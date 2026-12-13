@extends('layouts.portal')

@section('title', 'My Appointments | UniCare')

@section('page-title', 'My appointments')
@section('page-subtitle', 'Track the status of your counselling requests.')

@section('page-actions')
    <a href="{{ route('student.appointments.create') }}" class="btn btn-gold">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        New appointment
    </a>
@endsection

@php
    $tabs = [
        'all'      => ['label' => 'All',      'count' => $appointments->count()],
        'pending'  => ['label' => 'Pending',  'count' => $appointments->where('status', 'Pending')->count()],
        'approved' => ['label' => 'Approved', 'count' => $appointments->where('status', 'Approved')->count()],
        'rejected' => ['label' => 'Rejected', 'count' => $appointments->where('status', 'Rejected')->count()],
    ];
@endphp

@section('portal-content')

    <section class="card" data-filter-table>
        <div class="toolbar">
            <div class="tabs" role="tablist" aria-label="Filter appointments by status">
                @foreach ($tabs as $key => $tab)
                    <button type="button" class="tab" role="tab" data-filter="{{ $key }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $tab['label'] }} <span class="tab-count">{{ $tab['count'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                        <tr data-status="{{ strtolower($appointment->status) }}">
                            <td>{{ \Carbon\Carbon::parse($appointment->preferred_date)->format('d M Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}</td>
                            <td>@include('partials.purpose-tag', ['purpose' => $appointment->purpose])</td>
                            <td>@include('partials.status-badge', ['status' => $appointment->status])</td>
                            <td class="text-right">
                                @if ($appointment->status === 'Pending')
                                                                        <div class="actions">
                                        <a href="{{ route('student.appointments.edit', $appointment->id) }}" class="btn btn-outline btn-sm">Edit</a>
                                        <button type="button" class="btn btn-danger btn-sm"
                                                onclick="document.getElementById('delete-dialog-{{ $appointment->id }}').showModal()">Delete</button>
                                    </div>

                                    {{-- Esc closes it (built into <dialog>); clicking the dark area outside closes it too.
                                         Only the "Delete" button submits the form. --}}
                                    <dialog id="delete-dialog-{{ $appointment->id }}" class="dialog" aria-labelledby="delete-title-{{ $appointment->id }}"
                                            onclick="if (event.target === this) this.close()">
                                        <div class="dialog-head"><h2 id="delete-title-{{ $appointment->id }}">Delete this appointment?</h2></div>
                                        <div class="dialog-body">
                                            <p>Your {{ $appointment->purpose_label }} appointment on
                                               {{ \Carbon\Carbon::parse($appointment->preferred_date)->format('d M Y') }},
                                               {{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}
                                               will be permanently deleted. This can't be undone.</p>
                                        </div>
                                        <div class="dialog-actions">
                                            <button type="button" class="btn btn-outline" autofocus
                                                    onclick="this.closest('dialog').close()">Cancel</button>
                                            <form method="POST" action="{{ route('student.appointments.destroy', $appointment->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger-solid">Delete</button>
                                            </form>
                                        </div>
                                    </dialog>
                                @elseif ($appointment->status === 'Rejected')
                                    <button type="button" class="link-btn"
                                            onclick="document.getElementById('reason-dialog-{{ $appointment->id }}').showModal()">View reason</button>

                                    <dialog id="reason-dialog-{{ $appointment->id }}" class="dialog" aria-labelledby="reason-title-{{ $appointment->id }}">
                                        <div class="dialog-head"><h2 id="reason-title-{{ $appointment->id }}">Why your request was rejected</h2></div>
                                        <div class="dialog-body">
                                            <p>Your request for
                                               {{ \Carbon\Carbon::parse($appointment->preferred_date)->format('d M Y') }},
                                               {{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}
                                               was not approved.</p>
                                            <p class="dialog-quote">{{ $appointment->rejection_reason ?? 'No reason provided.' }}</p>
                                            <p class="field-hint">You can book a new appointment at another date or time.</p>
                                        </div>
                                        <div class="dialog-actions">
                                            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Close</button>
                                            <a href="{{ route('student.appointments.create') }}" class="btn btn-gold">Book again</a>
                                        </div>
                                    </dialog>
                                @else
                                    <span class="field-hint">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">
                                You have no appointments yet.
                                <a href="{{ route('student.appointments.create') }}" class="link">Book your first session</a>
                            </td>
                        </tr>
                    @endforelse
                    <tr data-empty-filter hidden>
                        <td colspan="5" class="table-empty">No appointments in this category.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card-footer">
            <span data-shown-count>Showing {{ $appointments->count() }} {{ Str::plural('appointment', $appointments->count()) }}</span>
        </div>
    </section>

@endsection

@push('scripts')
    @include('partials.table-filter')
@endpush