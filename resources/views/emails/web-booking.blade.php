{{-- PLACEHOLDER email for website bookings. Variables: $kind (received|staff|paid) $name $reference $tour $tier $start $travellers $total $paidNow $paymentStatus $customerEmail $customerPhone $adminUrl --}}
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#1f2937;">
    @if ($kind === 'staff')
        <h2 style="margin:0 0 12px;font-size:20px;">New website booking</h2>
        <p style="margin:0 0 12px;line-height:1.5;">A customer just booked on the website.</p>
    @elseif ($kind === 'paid')
        <h2 style="margin:0 0 12px;font-size:20px;">Payment received</h2>
        <p style="margin:0 0 12px;line-height:1.5;">Hello {{ $name }}, thank you. We have received your payment of <strong>{{ $paidNow }}</strong>.</p>
    @else
        <h2 style="margin:0 0 12px;font-size:20px;">We have received your booking</h2>
        <p style="margin:0 0 12px;line-height:1.5;">Hello {{ $name }}, thank you for choosing LuxyBiz. Our team will verify availability and confirm your booking.</p>
    @endif

    <table style="border-collapse:collapse;width:100%;margin:12px 0;font-size:14px;">
        <tr><td style="padding:6px 0;color:#6b7280;">Booking</td><td style="padding:6px 0;"><strong>{{ $reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#6b7280;">Package</td><td style="padding:6px 0;">{{ $tour }}@if ($tier) · {{ $tier }}@endif</td></tr>
        @if ($start)<tr><td style="padding:6px 0;color:#6b7280;">Travel date</td><td style="padding:6px 0;">{{ $start }}</td></tr>@endif
        <tr><td style="padding:6px 0;color:#6b7280;">Travellers</td><td style="padding:6px 0;">{{ $travellers }}</td></tr>
        <tr><td style="padding:6px 0;color:#6b7280;">Total (incl. GST)</td><td style="padding:6px 0;">{{ $total }}</td></tr>
        <tr><td style="padding:6px 0;color:#6b7280;">Payment</td><td style="padding:6px 0;">{{ ucfirst($paymentStatus) }}</td></tr>
        @if ($kind === 'staff')
            <tr><td style="padding:6px 0;color:#6b7280;">Customer</td><td style="padding:6px 0;">{{ $name }} · {{ $customerEmail }}@if ($customerPhone) · {{ $customerPhone }}@endif</td></tr>
        @endif
    </table>

    @if ($kind === 'staff' && $adminUrl)
        <p style="margin:12px 0;"><a href="{{ $adminUrl }}">Open this booking in the admin</a></p>
    @endif
    <p style="margin:16px 0 0;font-size:13px;color:#6b7280;">Airfare is not included. If you have any questions, just reply to this email.</p>
</div>
