@extends('admin.layouts.master')
@section('title', 'Contact enquiry #' . $enquiry->id)

@section('content')
<div class="d-flex align-items-center mb-3">
    <h1 class="h3 mb-0">Contact enquiry #{{ $enquiry->id }}</h1>
    <a class="btn btn-primary ms-auto" href="{{ route('admin.contact.enquiries.index') }}">Back</a>
</div>
<div class="card"><div class="card-body">
    <p><b>Date:</b> {{ $enquiry->created_at->format('d M Y, h:i A') }}</p>
    <p><b>Name:</b> {{ $enquiry->name }}</p>
    <p><b>Email:</b> <a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></p>
    <p><b>Phone:</b> {{ $enquiry->phone ?: '-' }}</p>
    <p><b>Travel time:</b> {{ $enquiry->travel_when ?: '-' }}</p>
    <p><b>Interested in:</b> {{ $enquiry->interest ?: '-' }}</p>
    <p class="mb-0"><b>Message:</b><br>{!! nl2br(e($enquiry->message ?: '-')) !!}</p>
</div></div>
@endsection
