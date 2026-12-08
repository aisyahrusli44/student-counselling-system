{{-- "View details" link that opens a centred window with the full request.
     A pending request can be approved or rejected straight from the window. --}}
@php $detailsId = 'details-dialog-' . $appointment->id; @endphp
<button type="button" class="link-btn" onclick="document.getElementById('{{ $detailsId }}').showModal()">View details</button>

<dialog id="{{ $detailsId }}" class="dialog" aria-labelledby="{{ $detailsId }}-title">
    <div class="dialog-head dialog-head-row">
        <h2 id="{{ $detailsId }}-title">Appointment details</h2>
        @include('partials.status-badge', ['status' => $appointment->status])
    </div>
    <div class="dialog-body">
        <dl class="info-list">
            <dt>Student</dt>
            <dd>{{ $appointment->user->name }}<br><span class="field-hint">{{ $appointment->user->student_id }}</span></dd>
            <dt>Phone</dt>
            <dd>@include('partials.phone-contact', ['user' => $appointment->user])</dd>
            <dt>Date</dt>
            <dd>{{ \Carbon\Carbon::parse($appointment->preferred_date)->format('l, d M Y') }}</dd>
            <dt>Time</dt>
            <dd>{{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}</dd>
            <dt>Purpose</dt>
            <dd>@include('partials.purpose-tag', ['purpose' => $appointment->purpose])</dd>
            @if ($appointment->purpose_label === 'Others')
                <dt>Description</dt><dd>{{ $appointment->purpose }}</dd>
            @endif
            <dt>Requested on</dt>
            <dd>{{ $appointment->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i A') }}</dd>
            @if ($appointment->status === 'Rejected')
                <dt>Rejection reason</dt><dd>{{ $appointment->rejection_reason ?? 'No reason provided.' }}</dd>
            @endif
        </dl>

        <h3 class="timeline-title">History</h3>
        @if ($appointment->logs->isEmpty())
            <p class="field-hint">No history recorded.</p>
        @else
            <ol class="timeline">
                @foreach ($appointment->logs as $log)
                    <li class="timeline-item timeline-{{ $log->action }}">
                        <div class="timeline-head">
                            <strong>{{ $log->label() }}</strong>
                            <span class="field-hint">{{ $log->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i A') }}</span>
                        </div>
                        <div class="field-hint">by {{ $log->actorName() }}</div>
                        @if ($log->note)
                            <div class="timeline-note">{{ $log->note }}</div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
    <div class="dialog-actions">
        <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Close</button>
        @if ($appointment->status === 'Pending')
            <button type="button" class="btn btn-danger"
                    onclick="this.closest('dialog').close(); document.getElementById('reject-dialog-{{ $appointment->id }}').showModal()">Reject</button>
            <button type="button" class="btn btn-primary"
                    onclick="this.closest('dialog').close(); document.getElementById('approve-dialog-{{ $appointment->id }}').showModal()">Approve</button>
        @endif
    </div>
</dialog>
