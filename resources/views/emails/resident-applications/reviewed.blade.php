<p>Hello {{ $application->applicant_name }},</p>

@if($approved)
    <p>Your resident portal application for {{ $application->property?->property_number }} {{ $application->property?->street }} has been approved.</p>
    <p>You can now log in to the resident portal using the email address and password you set when you applied.</p>
@else
    <p>Your resident portal application for {{ $application->property?->property_number }} {{ $application->property?->street }} has been reviewed and was not approved at this time.</p>
    @if($application->review_notes)
        <p>{{ $application->review_notes }}</p>
    @endif
@endif

<p>Regards,<br>{{ config('app.name') }}</p>
