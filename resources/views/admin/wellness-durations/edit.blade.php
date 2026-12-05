
@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <h5 class="mb-3">Edit Wellness Duration</h5>

        @include('admin.wellness-durations.form', [
            'duration' => $duration,
            'action' => route('admin.wellness-durations.update', $duration),
            'method' => 'PUT'
        ])
    </div>
</div>
@endsection
