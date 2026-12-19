{{-- PLACEHOLDER email for a booking status change. Variables: $name $reference $tour $status $label $message $note --}}
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#1f2937;">
    <h2 style="margin:0 0 12px;font-size:20px;">{{ $label }}</h2>
    <p style="margin:0 0 12px;line-height:1.5;">Hello {{ $name }},</p>
    <p style="margin:0 0 12px;line-height:1.5;">{{ $message }}</p>
    <p style="margin:0 0 12px;line-height:1.5;color:#44506b;">Booking <strong>{{ $reference }}</strong>@if ($tour) · {{ $tour }}@endif</p>
    @if ($note)
        <p style="margin:0 0 12px;line-height:1.5;">{{ $note }}</p>
    @endif
    <p style="margin:16px 0 0;font-size:13px;color:#6b7280;">If you have any questions, just reply to this email.</p>
</div>
