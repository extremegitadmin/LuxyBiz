
@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <h5 class="mb-3">Add Wellness Duration</h5>

        @include('admin.wellness-durations.form', [
            'duration' => null,
            'action' => route('admin.wellness-durations.store'),
            'method' => 'POST'
        ])
    </div>
</div>
@endsection
