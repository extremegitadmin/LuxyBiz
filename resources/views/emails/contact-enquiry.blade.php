<h2>New contact enquiry #{{ $enquiry->id }}</h2>
<p>
    <b>Name:</b> {{ $enquiry->name }}<br>
    <b>Email:</b> {{ $enquiry->email }}<br>
    <b>Phone:</b> {{ $enquiry->phone ?: '-' }}<br>
    <b>Travel time:</b> {{ $enquiry->travel_when ?: '-' }}<br>
    <b>Interested in:</b> {{ $enquiry->interest ?: '-' }}
</p>
<p><b>Message:</b><br>{!! nl2br(e($enquiry->message ?: '-')) !!}</p>
