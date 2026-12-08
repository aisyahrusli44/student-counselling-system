{{-- "View details" popover for every appointment, plus approve / reject buttons
     with confirmation dialogs while it is still pending. --}}
@if ($appointment->status === 'Pending')
    <div class="actions">
        @include('admin.partials.appointment-details', ['appointment' => $appointment])
        <button type="button" class="btn btn-primary btn-sm"
                onclick="document.getElementById('approve-dialog-{{ $appointment->id }}').showModal()">Approve</button>
        <button type="button" class="btn btn-danger btn-sm"
                onclick="document.getElementById('reject-dialog-{{ $appointment->id }}').showModal()">Reject</button>
    </div>

    <dialog id="approve-dialog-{{ $appointment->id }}" class="dialog" aria-labelledby="approve-title-{{ $appointment->id }}">
        <div class="dialog-head"><h2 id="approve-title-{{ $appointment->id }}">Approve appointment</h2></div>
        <div class="dialog-body">
            <p>Approve <strong>{{ $appointment->user->name }}</strong>'s request for
               {{ \Carbon\Carbon::parse($appointment->preferred_date)->format('d M Y') }},
               {{ \Carbon\Carbon::parse($appointment->preferred_time)->format('g:i A') }}?</p>
        </div>
        <div class="dialog-actions">
            <button type="button" class="btn btn-outline"
                    onclick="document.getElementById('approve-dialog-{{ $appointment->id }}').close()">Cancel</button>
            <form method="POST" action="{{ route('admin.appointments.approve', $appointment->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-primary">Confirm approve</button>
            </form>
        </div>
    </dialog>

    <dialog id="reject-dialog-{{ $appointment->id }}" class="dialog" aria-labelledby="reject-title-{{ $appointment->id }}">
        <form method="POST" action="{{ route('admin.appointments.reject', $appointment->id) }}">
            @csrf
            @method('PATCH')
            <div class="dialog-head"><h2 id="reject-title-{{ $appointment->id }}">Reject appointment</h2></div>
            <div class="dialog-body">
                <p>Please give a reason. The student will see it in their appointments.</p>
                <label class="field-label" for="rejection-reason-{{ $appointment->id }}">Rejection reason</label>
                <textarea id="rejection-reason-{{ $appointment->id }}" name="rejection_reason" class="textarea"
                          placeholder="Enter the reason for rejection…" maxlength="1000" required></textarea>
            </div>
            <div class="dialog-actions">
                <button type="button" class="btn btn-outline"
                        onclick="document.getElementById('reject-dialog-{{ $appointment->id }}').close()">Cancel</button>
                <button type="submit" class="btn btn-danger-solid">Confirm reject</button>
            </div>
        </form>
    </dialog>
@else
    @include('admin.partials.appointment-details', ['appointment' => $appointment])
@endif