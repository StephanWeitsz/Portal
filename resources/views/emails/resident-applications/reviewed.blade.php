<p>Hello {{ $application->applicant_name }},</p>

@if($approved)
    <p>Your portal registration for {{ $application->property?->property_number }} {{ $application->property?->street }} has been verified.</p>
    <p>You can now log in to the resident portal using the email address and password you set when you applied.</p>
@else
    <p>We could not verify your registration for {{ $application->property?->property_number }} {{ $application->property?->street }}.</p>
    @if($application->review_notes)
        <p>{{ $application->review_notes }}</p>
    @endif
@endif

<p>Regards,<br>{{ config('app.name') }}</p>
