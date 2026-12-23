@extends('admin.layouts.master')
@section('title', 'Enquiry ' . $enquiry->ref)

@section('content')
<div class="d-flex align-items-center mb-3">
    <h1 class="h3 mb-0">Enquiry {{ $enquiry->ref }}</h1>
    <a class="btn btn-primary ms-auto" href="{{ route('admin.customize.enquiries.index') }}">Back</a>
</div>
<div class="card"><div class="card-body">
    @include('admin.customize-enquiries.details')
</div></div>
@endsection
