@php $s = $enquiry->summary; @endphp
<p>
    <b>Reference:</b> {{ $enquiry->ref }}<br>
    <b>Name:</b> {{ $enquiry->name }}<br>
    <b>Email:</b> {{ $enquiry->email }}<br>
    <b>Phone:</b> {{ $enquiry->phone }}<br>
    <b>Travel month:</b> {{ $enquiry->travel_month ?: '-' }}<br>
    <b>Notes:</b> {{ $enquiry->notes ?: '-' }}
</p>
<p>
    <b>Package:</b> {{ $enquiry->package_name }}<br>
    <b>Total days:</b> {{ $s['customDays'] }} ({{ $s['extraDays'] }} extra)<br>
    <b>Extra days note:</b> {{ $s['extraDaysNote'] ?? '-' }}
</p>
@foreach ($s['days'] as $d)
    <p>
        <b>Day {{ $d['day'] }}{{ empty($d['title']) ? '' : ': ' . $d['title'] }}</b>
        @if ($d['skipped']) (skipped) @else ({{ $d['daysToSpend'] }} day(s)) @endif<br>
        @if (! $d['skipped'])
            Selected: {{ implode('; ', $d['keep'] ?? []) ?: 'None' }}<br>
        @endif
        Not wanted: {{ implode('; ', $d['avoid'] ?? []) ?: 'None' }}
    </p>
@endforeach
