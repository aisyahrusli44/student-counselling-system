{{-- A student's phone number for admin pages. Usage: @include('partials.phone-contact', ['user' => $user]) --}}
@if ($user->phone)
    <span class="phone-number">{{ $user->phone_display }}</span>
@else
    <span class="field-hint">Not provided</span>
@endif
